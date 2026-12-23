<?php

namespace App\Enums;

enum LiveClassStatus: string
{
    case Scheduled = 'scheduled';
    case Live = 'live';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** The only place that defines the lifecycle. */
    public function canChangeTo(self $to): bool
    {
        return match ($this) {
            self::Scheduled => in_array($to, [self::Live, self::Cancelled], true),
            self::Live => $to === self::Completed,
            self::Completed, self::Cancelled => false,
        };
    }
}
