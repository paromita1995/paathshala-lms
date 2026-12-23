<?php

namespace App\Enums;

/**
 * unverified means that the student opened the join link, but no provider event
 * confirmed that they were in the room. It never counts as attended.
 */
enum AttendanceStatus: string
{
    case Absent = 'absent';
    case Unverified = 'unverified';
    case Partial = 'partial';
    case Present = 'present';
}
