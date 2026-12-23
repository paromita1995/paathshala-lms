<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Enrolments of a course or a student with progress and attendance, in a fixed number of queries. */
class CourseReport
{
    public function __construct(
        private readonly ProgressService $progress,
        private readonly AttendanceReport $attendance,
    ) {}

    /** @param array{q?: string|null, batch_id?: int|string|null} $filters */
    public function students(Course $course, User $viewer, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $page = Enrolment::visibleTo($viewer)
            ->active()
            ->where('course_id', $course->id)
            ->with(['student:id,name,email', 'batch:id,name'])
            ->when($filters['batch_id'] ?? null, fn ($q, $id) => $q->where('batch_id', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('student', fn ($s) => $s
                ->whereLike('name', "%$term%")->orWhereLike('email', "%$term%")))
            ->join('users', 'users.id', '=', 'enrolments.student_id')
            ->orderBy('users.name')->select('enrolments.*')
            ->paginate($perPage, pageName: 'students')->withQueryString();

        $ids = $page->getCollection()->pluck('student_id');
        $progress = $this->progress->forCourse($course->id, $ids);
        $attendance = $this->attendance->forCourse($course->id, $ids);

        $page->getCollection()->each(function (Enrolment $enrolment) use ($progress, $attendance) {
            $enrolment->setAttribute('progress', $progress[$enrolment->student_id]);
            $enrolment->setAttribute('attendance', $attendance[$enrolment->student_id]);
        });

        return $page;
    }

    /** The student's own record, past enrolments included. */
    public function forStudent(User $student, int $perPage = 15): LengthAwarePaginator
    {
        $page = Enrolment::where('student_id', $student->id)
            ->with(['course:id,code,title,status', 'batch:id,name'])
            ->orderByDesc('enrolled_at')->orderByDesc('id')->paginate($perPage);

        $ids = $page->getCollection()->pluck('course_id');
        $progress = $this->progress->forStudent($student->id, $ids);
        $attendance = $this->attendance->forStudent($student->id, $ids);

        $page->getCollection()->each(function (Enrolment $enrolment) use ($progress, $attendance) {
            $enrolment->setAttribute('progress', $progress[$enrolment->course_id]);
            $enrolment->setAttribute('attendance', $attendance[$enrolment->course_id]);
        });

        return $page;
    }
}
