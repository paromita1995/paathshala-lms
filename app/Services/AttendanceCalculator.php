<?php

namespace App\Services;

use App\Models\AttendanceEvent;
use App\Support\AttendanceSummary;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Turns join/leave events into connected time. Pure: no database access and no clock.
 *
 * - Every connection (device or tab) becomes its own list of intervals.
 * - Intervals are cut to the class window, then overlapping ones are merged, so two devices
 *   do not count double and the gap between leaving and rejoining is not counted.
 * - A connection without a leave event is closed at the end of the class and the result is
 *   flagged as estimated. While the class is still running it is not counted yet.
 */
class AttendanceCalculator
{
    /** @param Collection<int, AttendanceEvent> $events joined/left events of one student in one class */
    public function calculate(Collection $events, ?CarbonInterface $startedAt, ?CarbonInterface $endedAt): AttendanceSummary
    {
        $sorted = $events
            ->whereIn('type', [AttendanceEvent::JOINED, AttendanceEvent::LEFT])
            ->sortBy([
                fn ($a, $b) => $a->occurred_at <=> $b->occurred_at,
                // Same second: a join comes before the leave that belongs to it.
                fn ($a, $b) => $a->type <=> $b->type,
            ]);

        $joins = $sorted->where('type', AttendanceEvent::JOINED);
        if ($joins->isEmpty()) {
            return new AttendanceSummary(null, null, 0, 0, false);
        }

        $intervals = [];
        $openAnywhere = false;

        foreach ($sorted->groupBy('connection_id') as $connection) {
            $openedAt = null;
            foreach ($connection as $event) {
                if ($event->type === AttendanceEvent::JOINED) {
                    $openedAt ??= $event->occurred_at;
                } elseif ($openedAt) {
                    $intervals[] = [$openedAt, $event->occurred_at];
                    $openedAt = null;
                }
            }
            if ($openedAt) {
                $openAnywhere = true;
                if ($endedAt) {
                    $intervals[] = [$openedAt, $endedAt];
                }
            }
        }

        $lastLeft = $openAnywhere ? $endedAt : $sorted->where('type', AttendanceEvent::LEFT)->last()?->occurred_at;

        return new AttendanceSummary(
            firstJoinedAt: $joins->first()->occurred_at,
            lastLeftAt: $endedAt && $lastLeft?->gt($endedAt) ? $endedAt : $lastLeft,
            durationSeconds: $this->mergedSeconds($intervals, $startedAt, $endedAt),
            joinCount: $joins->count(),
            isEstimated: $openAnywhere && $endedAt !== null,
        );
    }

    /** @param list<array{CarbonInterface, CarbonInterface}> $intervals */
    private function mergedSeconds(array $intervals, ?CarbonInterface $from, ?CarbonInterface $to): int
    {
        $ranges = collect($intervals)
            ->map(fn (array $i) => [
                max($i[0]->getTimestamp(), $from?->getTimestamp() ?? PHP_INT_MIN),
                min($i[1]->getTimestamp(), $to?->getTimestamp() ?? PHP_INT_MAX),
            ])
            ->filter(fn (array $r) => $r[1] > $r[0])
            ->sortBy(fn (array $r) => $r[0]);

        $total = 0;
        $coveredUntil = PHP_INT_MIN;
        foreach ($ranges as [$start, $end]) {
            $total += max(0, $end - max($start, $coveredUntil));
            $coveredUntil = max($coveredUntil, $end);
        }

        return $total;
    }
}
