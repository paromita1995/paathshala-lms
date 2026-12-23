<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;

class CourseOutline
{
    public function __construct(private readonly ProgressService $progress) {}

    /** Loads modules and lessons as this user may see them. Students never receive unpublished lessons. */
    public function load(Course $course, User $user): Course
    {
        $course->load([
            'instructor:id,name',
            'modules.lessons' => fn ($query) => $query
                ->select(['id', 'module_id', 'title', 'type', 'position', 'is_published'])
                ->when($user->isStudent(), fn ($q) => $q
                    ->where('is_published', true)
                    ->withExists(['completions as is_completed' => fn ($c) => $c->where('student_id', $user->id)])),
        ]);

        if ($user->isStudent()) {
            $course->setAttribute('progress', $this->progress->forStudent($user->id, [$course->id])[$course->id]);
        } else {
            $course->load(['batches' => fn ($q) => $q
                ->with('instructor:id,name')->withCount('activeEnrolments')
                ->when(! $user->isAdmin() && ! $course->isLedBy($user), fn ($b) => $b->where('instructor_id', $user->id))]);
        }

        return $course;
    }
}
