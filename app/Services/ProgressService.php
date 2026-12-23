<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\User;
use App\Support\Progress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * progress = completed published lessons / published lessons.
 *
 * It is calculated on read and never stored, so publishing or unpublishing a lesson takes
 * effect at once. Completions of a lesson that is unpublished later are kept, but they are
 * left out of both sides of the fraction until it is published again.
 */
class ProgressService
{
    public function complete(User $student, Lesson $lesson): void
    {
        LessonCompletion::createOrFirst(
            ['student_id' => $student->id, 'lesson_id' => $lesson->id],
            ['completed_at' => now()],
        );
    }

    public function undo(User $student, Lesson $lesson): void
    {
        LessonCompletion::where(['student_id' => $student->id, 'lesson_id' => $lesson->id])->delete();
    }

    /**
     * @param  iterable<int>  $courseIds
     * @return Collection<int, Progress> keyed by course id
     */
    public function forStudent(int $studentId, iterable $courseIds): Collection
    {
        $courseIds = collect($courseIds)->unique()->values();
        $published = $this->publishedCounts($courseIds);
        $completed = $this->completions()
            ->where('lesson_completions.student_id', $studentId)
            ->whereIn('modules.course_id', $courseIds)
            ->groupBy('modules.course_id')
            ->selectRaw('modules.course_id as id, count(*) as total')
            ->pluck('total', 'id');

        return $courseIds->mapWithKeys(fn (int $id) => [
            $id => new Progress((int) ($completed[$id] ?? 0), (int) ($published[$id] ?? 0)),
        ]);
    }

    /**
     * @param  iterable<int>  $studentIds
     * @return Collection<int, Progress> keyed by student id
     */
    public function forCourse(int $courseId, iterable $studentIds): Collection
    {
        $studentIds = collect($studentIds)->unique()->values();
        $published = (int) ($this->publishedCounts(collect([$courseId]))[$courseId] ?? 0);
        $completed = $this->completions()
            ->where('modules.course_id', $courseId)
            ->whereIn('lesson_completions.student_id', $studentIds)
            ->groupBy('lesson_completions.student_id')
            ->selectRaw('lesson_completions.student_id as id, count(*) as total')
            ->pluck('total', 'id');

        return $studentIds->mapWithKeys(fn (int $id) => [$id => new Progress((int) ($completed[$id] ?? 0), $published)]);
    }

    private function publishedCounts(Collection $courseIds): Collection
    {
        return DB::table('lessons')->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->whereIn('modules.course_id', $courseIds)
            ->where('lessons.is_published', true)
            ->groupBy('modules.course_id')
            ->selectRaw('modules.course_id as id, count(*) as total')
            ->pluck('total', 'id');
    }

    private function completions()
    {
        return DB::table('lesson_completions')
            ->join('lessons', 'lessons.id', '=', 'lesson_completions.lesson_id')
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where('lessons.is_published', true);
    }
}
