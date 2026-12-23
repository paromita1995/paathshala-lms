<?php

namespace App\Live;

use Carbon\CarbonImmutable;

/** A vendor event translated into the LMS vocabulary. */
final readonly class ProviderEvent
{
    public function __construct(
        public string $id,
        public string $type, // AttendanceEvent::JOINED or ::LEFT
        public string $roomId,
        public int $userId,
        public string $connectionId,
        public CarbonImmutable $occurredAt,
    ) {}
}
