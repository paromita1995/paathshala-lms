<?php

namespace App\Services;

use App\Enums\CourseStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\LiveClassStatus;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly ProgressService $progress,
        private readonly AttendanceReport $attendance,
    ) {}

    /** @return array{counts: array<string, int>, upcoming: Collection, courses: Collection} */
    public function for(User $user): array
    {
        $upcoming = LiveClass::visibleTo($user)->upcoming()
            ->with(['course:id,code,title', 'batch:id,name', 'instructor:id,name'])
            ->where('ends_at', '>', now()->subMinutes(config('lms.live.overrun_minutes')))
            ->orderBy('starts_at');

        return [
            'counts' => $user->isStudent() ? $this->studentCounts($user) : $this->staffCounts($user),
            'upcoming' => $upcoming->limit(5)->get(),
            'courses' => $user->isStudent() ? $this->studentCourses($user) : $this->staffCourses($user),
        ];
    }

    /** @return array<string, int> */
    private function staffCounts(User $user): array
    {
        $counts = [
            'active_courses' => Course::visibleTo($user)->where('status', CourseStatus::Active)->count(),
            'active_enrolments' => Enrolment::visibleTo($user)->active()->count(),
            'upcoming_classes' => LiveClass::visibleTo($user)->where('status', LiveClassStatus::Scheduled)->where('starts_at', '>', now())->count(),
            'live_now' => LiveClass::visibleTo($user)->where('status', LiveClassStatus::Live)->count(),
        ];

        return $user->isAdmin()
            ? [...$counts, 'active_students' => User::where(['role' => Role::Student, 'is_active' => true])->count()]
            : $counts;
    }

    /** @return array<string, int> */
    private function studentCounts(User $user): array
    {
        return [
            'active_courses' => Course::visibleTo($user)->count(),
            'upcoming_classes' => LiveClass::visibleTo($user)->where('status', LiveClassStatus::Scheduled)->where('starts_at', '>', now())->count(),
            'live_now' => LiveClass::visibleTo($user)->where('status', LiveClassStatus::Live)->count(),
        ];
    }

    private function staffCourses(User $user): Collection
    {
        return Course::visibleTo($user)->where('status', CourseStatus::Active)
            ->with('instructor:id,name')
            ->withCount(['enrolments as students_count' => fn ($q) => $q->visibleTo($user)->where('status', EnrolmentStatus::Active)])
            ->orderBy('title')->limit(6)->get();
    }

    private function studentCourses(User $user): Collection
    {
        $courses = Course::visibleTo($user)->with('instructor:id,name')->orderBy('title')->limit(12)->get();
        $progress = $this->progress->forStudent($user->id, $courses->modelKeys());
        $attendance = $this->attendance->forStudent($user->id, $courses->modelKeys());

        return $courses->each(function (Course $course) use ($progress, $attendance) {
            $course->setAttribute('progress', $progress[$course->id]);
            $course->setAttribute('attendance', $attendance[$course->id]);
        });
    }
}
