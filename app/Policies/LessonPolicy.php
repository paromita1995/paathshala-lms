<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LessonPolicy
{
    public function view(User $user, Lesson $lesson): Response
    {
        $courseVisible = Course::visibleTo($user)->whereKey($lesson->module->course_id)->exists();

        return $courseVisible && (! $user->isStudent() || $lesson->is_published)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function complete(User $user, Lesson $lesson): Response
    {
        $view = $this->view($user, $lesson);

        return $view->allowed() && ! $user->isStudent()
            ? Response::deny('Only students complete lessons.')
            : $view;
    }

    public function update(User $user, Lesson $lesson): bool
    {
        return $user->isAdmin() || $lesson->module->course->isLedBy($user);
    }
}
