<?php

namespace App\Support;

use Carbon\CarbonInterface;

final readonly class AttendanceSummary
{
    public function __construct(
        public ?CarbonInterface $firstJoinedAt,
        public ?CarbonInterface $lastLeftAt,
        public int $durationSeconds,
        public int $joinCount,
        public bool $isEstimated,
    ) {}
}
