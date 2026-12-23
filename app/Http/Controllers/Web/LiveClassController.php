<?php

namespace App\Http\Controllers\Web;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceOverrideRequest;
use App\Http\Requests\CancelLiveClassRequest;
use App\Http\Requests\LiveClassRequest;
use App\Http\Requests\RecordingRequest;
use App\Live\ProviderRegistry;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\LiveClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LiveClassController extends Controller
{
    public function __construct(
        private readonly LiveClassService $liveClasses,
        private readonly ProviderRegistry $providers,
    ) {}

    public function index(Request $request): View
    {
        $past = $request->string('when')->value() === 'past';

        return view('live.index', [
            'past' => $past,
            'classes' => LiveClass::visibleTo($request->user())
                ->with(['course:id,code,title', 'batch:id,name', 'instructor:id,name'])
                ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('title', 'like', "%$term%"))
                ->when($past, fn ($q) => $q->past()->orderByDesc('starts_at'), fn ($q) => $q->upcoming()->orderBy('starts_at'))
                ->paginate(10)->withQueryString(),
        ]);
    }

    public function show(Request $request, LiveClass $liveClass): View
    {
        Gate::authorize('view', $liveClass);
        $user = $request->user();

        return view('live.show', [
            'class' => $liveClass->load(['course', 'batch', 'instructor', 'transitions.author:id,name']),
            'joinable' => $this->liveClasses->isJoinable($liveClass),
            'provider' => $this->providers->get($liveClass->provider),
            'canManage' => Gate::allows('manage', $liveClass),
            'mine' => $user->isStudent() ? $liveClass->attendances()->firstWhere('student_id', $user->id) : null,
        ]);
    }

    public function create(Course $course): View
    {
        Gate::authorize('view', $course);
        Gate::authorize('scheduleClass', $course);

        return $this->form($course, new LiveClass(['provider' => config('lms.live.default_provider')]));
    }

    public function store(LiveClassRequest $request, Course $course): RedirectResponse
    {
        $liveClass = $this->liveClasses->schedule($course, $request->classData(), $request->user());

        return redirect()->route('live.show', $liveClass)->with('success', 'Live class scheduled.');
    }

    public function edit(LiveClass $liveClass): View
    {
        Gate::authorize('manage', $liveClass);

        return $this->form($liveClass->course, $liveClass);
    }

    public function update(LiveClassRequest $request, LiveClass $liveClass): RedirectResponse
    {
        Gate::authorize('manage', $liveClass);
        $this->liveClasses->reschedule($liveClass, $request->classData());

        return redirect()->route('live.show', $liveClass)->with('success', 'Live class saved.');
    }

    public function start(Request $request, LiveClass $liveClass): RedirectResponse
    {
        Gate::authorize('manage', $liveClass);
        $this->liveClasses->start($liveClass, $request->user());

        return back()->with('success', 'The class is live. Students can join now.');
    }

    public function complete(Request $request, LiveClass $liveClass): RedirectResponse
    {
        Gate::authorize('manage', $liveClass);
        $this->liveClasses->complete($liveClass, $request->user());

        return back()->with('success', 'Class completed. Attendance is final.');
    }

    public function cancel(CancelLiveClassRequest $request, LiveClass $liveClass): RedirectResponse
    {
        $this->liveClasses->cancel($liveClass, $request->user(), $request->validated('reason'));

        return back()->with('success', 'Class cancelled.');
    }

    public function join(Request $request, LiveClass $liveClass): RedirectResponse
    {
        Gate::authorize('view', $liveClass);

        return redirect()->away($this->liveClasses->join($liveClass, $request->user(), asHost: ! $request->user()->isStudent()));
    }

    public function recording(RecordingRequest $request, LiveClass $liveClass): RedirectResponse
    {
        $this->liveClasses->attachRecording($liveClass, $request->validated('recording_url'));

        return back()->with('success', 'Recording link saved.');
    }

    /** HTML fragment that the class page loads, and refreshes while the class is live. */
    public function attendance(LiveClass $liveClass): View
    {
        Gate::authorize('manage', $liveClass);

        return view('live.attendance', [
            'class' => $liveClass,
            'attendances' => $liveClass->attendances()->with(['student:id,name,email', 'batch:id,name'])
                ->join('users', 'users.id', '=', 'attendances.student_id')->orderBy('users.name')
                ->select('attendances.*')->paginate(25),
        ]);
    }

    public function override(AttendanceOverrideRequest $request, Attendance $attendance, AttendanceService $service): RedirectResponse
    {
        $status = $request->validated('status');
        $service->override($attendance, $status ? AttendanceStatus::from($status) : null, $request->validated('note'), $request->user());

        return back()->with('success', $status ? 'Attendance corrected.' : 'Correction removed.');
    }

    private function form(Course $course, LiveClass $liveClass): View
    {
        $user = auth()->user();
        $wholeCourse = $user->isAdmin() || $course->isLedBy($user);
        $batches = $course->batches()->when(! $wholeCourse, fn ($q) => $q->where('instructor_id', $user->id))->get();

        return view('live.form', [
            'course' => $course,
            'class' => $liveClass,
            'wholeCourse' => $wholeCourse,
            'batches' => $batches->pluck('name', 'id'),
            'providers' => $this->providers->options(),
            'instructors' => $wholeCourse
                ? User::where('role', Role::Instructor)->whereKey($batches->pluck('instructor_id')->push($course->instructor_id)->filter()->unique())->orderBy('name')->pluck('name', 'id')
                : collect([$user->id => $user->name]),
        ]);
    }
}
