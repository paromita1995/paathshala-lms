<?php

namespace App\Http\Controllers\Web;

use App\Enums\CourseStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\BatchRequest;
use App\Http\Requests\CourseRequest;
use App\Models\Batch;
use App\Models\Course;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\CourseOutline;
use App\Services\CourseReport;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request, ProgressService $progress): View
    {
        $user = $request->user();
        $courses = Course::visibleTo($user)->with('instructor:id,name')
            ->withCount(['enrolments as students_count' => fn ($q) => $q->active()])
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->whereAny(['title', 'code'], 'like', "%$term%"))
            ->when(CourseStatus::tryFrom($request->string('status')->value()), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('title')->paginate(10)->withQueryString();

        return view('courses.index', [
            'courses' => $courses,
            'progress' => $user->isStudent() ? $progress->forStudent($user->id, $courses->pluck('id')) : collect(),
        ]);
    }

    public function show(Request $request, Course $course, CourseOutline $outline, CourseReport $report): View
    {
        Gate::authorize('view', $course);
        $user = $request->user();

        return view('courses.show', [
            'course' => $outline->load($course, $user),
            'classes' => LiveClass::visibleTo($user)->where('course_id', $course->id)
                ->with(['batch:id,name', 'instructor:id,name'])->upcoming()->orderBy('starts_at')->limit(5)->get(),
            'students' => $user->isStudent() ? null : $report->students($course, $user, $request->only('q', 'batch_id'), 10),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('admin');

        return view('courses.form', ['course' => new Course(['status' => CourseStatus::Draft]), 'instructors' => $this->instructors()]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        return redirect()->route('courses.show', Course::create($request->validated()))->with('success', 'Course created.');
    }

    public function edit(Course $course): View
    {
        Gate::authorize('admin');

        return view('courses.form', ['course' => $course, 'instructors' => $this->instructors()]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()->route('courses.show', $course)->with('success', 'Course saved.');
    }

    public function createBatch(Course $course): View
    {
        Gate::authorize('admin');

        return view('courses.batch', ['course' => $course, 'batch' => new Batch, 'instructors' => $this->instructors()]);
    }

    public function storeBatch(BatchRequest $request, Course $course): RedirectResponse
    {
        $course->batches()->create($request->validated());

        return redirect()->route('courses.show', $course)->with('success', 'Batch created.');
    }

    public function editBatch(Batch $batch): View
    {
        Gate::authorize('admin');

        return view('courses.batch', ['course' => $batch->course, 'batch' => $batch, 'instructors' => $this->instructors()]);
    }

    public function updateBatch(BatchRequest $request, Batch $batch): RedirectResponse
    {
        $batch->update($request->validated());

        return redirect()->route('courses.show', $batch->course_id)->with('success', 'Batch saved.');
    }

    private function instructors(): Collection
    {
        return User::where(['role' => Role::Instructor, 'is_active' => true])->orderBy('name')->pluck('name', 'id');
    }
}
