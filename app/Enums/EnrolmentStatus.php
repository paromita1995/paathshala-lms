<?php

namespace App\Enums;

/**
 * active    full access.
 * inactive  paused (fees, leave). No access; can be made active again.
 * cancelled final. A returning student gets a new enrolment row.
 */
enum EnrolmentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Cancelled = 'cancelled';

    public function canChangeTo(self $to): bool
    {
        return match ($this) {
            self::Active => in_array($to, [self::Inactive, self::Cancelled], true),
            self::Inactive => in_array($to, [self::Active, self::Cancelled], true),
            self::Cancelled => false,
        };
    }
}
