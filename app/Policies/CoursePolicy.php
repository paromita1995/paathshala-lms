<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CoursePolicy
{
    /** 404, not 403: a student cannot find out which course ids exist. */
    public function view(User $user, Course $course): Response
    {
        return Course::visibleTo($user)->whereKey($course->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Course details, status, instructor and batches. */
    public function administer(User $user, ?Course $course = null): bool
    {
        return $user->isAdmin();
    }

    /** Modules and lessons. */
    public function manageContent(User $user, Course $course): bool
    {
        return $user->isAdmin() || $course->isLedBy($user);
    }

    /** Staff side of a course: rosters and reports. Rows are narrowed further by visibleTo(). */
    public function viewReports(User $user, Course $course): bool
    {
        return ! $user->isStudent() && $this->view($user, $course)->allowed();
    }

    public function scheduleClass(User $user, Course $course): bool
    {
        return $this->viewReports($user, $course);
    }
}
