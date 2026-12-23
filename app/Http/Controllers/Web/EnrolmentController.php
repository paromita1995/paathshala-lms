<?php

namespace App\Http\Controllers\Web;

use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnrolmentRequest;
use App\Http\Requests\EnrolmentStatusRequest;
use App\Http\Requests\EnrolmentTransferRequest;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use App\Services\EnrolmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EnrolmentController extends Controller
{
    public function __construct(private readonly EnrolmentService $enrolments) {}

    public function index(Request $request): View
    {
        Gate::authorize('admin');

        return view('enrolments.index', [
            'enrolments' => Enrolment::with(['student:id,name,email', 'course:id,code,title', 'batch:id,name'])
                ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q
                    ->whereHas('student', fn ($s) => $s->whereAny(['name', 'email'], 'like', "%$term%")))
                ->when($request->integer('course_id'), fn ($q, $id) => $q->where('course_id', $id))
                ->when(EnrolmentStatus::tryFrom($request->string('status')->value()), fn ($q, $status) => $q->where('status', $status))
                ->latest('id')->paginate(15)->withQueryString(),
            'courses' => Course::orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('admin');
        $course = Course::with('batches')->find($request->integer('course_id'));

        return view('enrolments.create', [
            'courses' => Course::where('status', '!=', 'archived')->orderBy('title')->pluck('title', 'id'),
            'course' => $course,
            'students' => $course ? User::where(['role' => Role::Student, 'is_active' => true])
                ->whereDoesntHave('enrolments', fn ($q) => $q->active()->where('course_id', $course->id))
                ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->whereAny(['name', 'email'], 'like', "%$term%"))
                ->orderBy('name')->limit(50)->get(['id', 'name', 'email']) : collect(),
        ]);
    }

    public function store(EnrolmentRequest $request): RedirectResponse
    {
        $enrolment = $this->enrolments->enrol(
            User::findOrFail($request->validated('student_id')),
            Course::findOrFail($request->validated('course_id')),
            Batch::find($request->validated('batch_id')),
            $request->user(),
        );

        return redirect()->route('enrolments.show', $enrolment)->with('success', 'Student enrolled.');
    }

    public function show(Enrolment $enrolment): View
    {
        Gate::authorize('admin');

        return view('enrolments.show', [
            'enrolment' => $enrolment->load(['student', 'course.batches', 'batch', 'changes.fromBatch', 'changes.toBatch', 'changes.author']),
        ]);
    }

    public function transfer(EnrolmentTransferRequest $request, Enrolment $enrolment): RedirectResponse
    {
        $this->enrolments->transfer(
            $enrolment, Batch::findOrFail($request->validated('batch_id')), $request->validated('reason'), $request->user(),
        );

        return back()->with('success', 'Student moved. Upcoming classes now follow the new batch.');
    }

    public function status(EnrolmentStatusRequest $request, Enrolment $enrolment): RedirectResponse
    {
        $changed = $this->enrolments->changeStatus(
            $enrolment, EnrolmentStatus::from($request->validated('status')), $request->validated('reason'), $request->user(),
        );

        return back()->with('success', "Enrolment is now {$changed->status->value}.");
    }
}
