<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * attendance = classes marked present / classes on the student's roster.
 *
 * The roster is written when a class is completed, so a later batch transfer changes neither
 * side of the fraction.
 */
class AttendanceReport
{
    /** @return Collection<int, array{held: int, present: int, percent: int|null}> keyed by course id */
    public function forStudent(int $studentId, iterable $courseIds): Collection
    {
        return $this->summarise('live_classes.course_id', $courseIds, fn ($q) => $q->where('attendances.student_id', $studentId));
    }

    /** @return Collection<int, array{held: int, present: int, percent: int|null}> keyed by student id */
    public function forCourse(int $courseId, iterable $studentIds): Collection
    {
        return $this->summarise('attendances.student_id', $studentIds, fn ($q) => $q->where('live_classes.course_id', $courseId));
    }

    private function summarise(string $groupBy, iterable $ids, callable $filter): Collection
    {
        $ids = collect($ids)->unique()->values();
        $rows = DB::table('attendances')
            ->join('live_classes', 'live_classes.id', '=', 'attendances.live_class_id')
            ->where('live_classes.status', 'completed')
            ->whereIn($groupBy, $ids)
            ->tap($filter)
            ->groupBy($groupBy)
            ->selectRaw("$groupBy as id, count(*) as held, sum(case when coalesce(override_status, attendances.status) = ? then 1 else 0 end) as present", [AttendanceStatus::Present->value])
            ->get()->keyBy('id');

        return $ids->mapWithKeys(function (int $id) use ($rows) {
            $held = (int) ($rows[$id]->held ?? 0);
            $present = (int) ($rows[$id]->present ?? 0);

            return [$id => ['held' => $held, 'present' => $present, 'percent' => $held ? (int) round($present * 100 / $held) : null]];
        });
    }
}
