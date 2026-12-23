<?php

namespace Tests\Unit;

use App\Models\AttendanceEvent;
use App\Services\AttendanceCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttendanceCalculatorTest extends TestCase
{
    /** Events are [type, minute, connection]; the class runs from minute 0 to 60. */
    public static function cases(): array
    {
        return [
            'no events' => [[], 0, 0, false],
            'full class' => [[['joined', 0, 'a'], ['left', 60, 'a']], 60, 1, false],
            'gap is not counted' => [[['joined', 0, 'a'], ['left', 10, 'a'], ['joined', 20, 'b'], ['left', 60, 'b']], 50, 2, false],
            'two devices count once' => [[['joined', 0, 'phone'], ['joined', 5, 'laptop'], ['left', 40, 'phone'], ['left', 50, 'laptop']], 50, 2, false],
            'time outside the class is cut' => [[['joined', -10, 'a'], ['left', 75, 'a']], 60, 1, false],
            'repeated join on one connection' => [[['joined', 0, 'a'], ['joined', 5, 'a'], ['left', 30, 'a']], 30, 2, false],
            'leave without join' => [[['left', 30, 'a']], 0, 0, false],
            'no leave event' => [[['joined', 45, 'a']], 15, 1, true],
            'three visits' => [[['joined', 0, 'a'], ['left', 10, 'a'], ['joined', 15, 'b'], ['left', 35, 'b'], ['joined', 40, 'c'], ['left', 60, 'c']], 50, 3, false],
        ];
    }

    #[DataProvider('cases')]
    public function test_connected_minutes(array $events, int $minutes, int $joins, bool $estimated): void
    {
        $start = CarbonImmutable::parse('2027-01-01 10:00:00');
        $summary = (new AttendanceCalculator)->calculate(
            collect($events)->map(fn (array $e) => new AttendanceEvent(['type' => $e[0], 'occurred_at' => $start->addMinutes($e[1]), 'connection_id' => $e[2]])),
            $start,
            $start->addMinutes(60),
        );

        $this->assertSame($minutes * 60, $summary->durationSeconds);
        $this->assertSame($joins, $summary->joinCount);
        $this->assertSame($estimated, $summary->isEstimated);
    }
}
