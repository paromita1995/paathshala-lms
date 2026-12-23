<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Timestamps are stored in UTC. Conversion happens only here, at the edges. */
class Time
{
    public static function zone(): string
    {
        return auth()->user()?->timezone ?? config('lms.default_timezone');
    }

    public static function format(?CarbonInterface $time, string $format = 'D, j M Y, g:i A T'): string
    {
        return $time ? $time->setTimezone(self::zone())->format($format) : '–';
    }

    /** Value for an <input type="datetime-local">. */
    public static function forInput(?CarbonInterface $time): ?string
    {
        return $time?->setTimezone(self::zone())->format('Y-m-d\TH:i');
    }

    /** Input with an offset keeps it; input without one is read in the user's time zone. */
    public static function parse(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, self::zone())->utc();
    }

    public static function duration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);

        return $minutes >= 60 ? intdiv($minutes, 60).'h '.($minutes % 60).'m' : $minutes.'m';
    }
}
