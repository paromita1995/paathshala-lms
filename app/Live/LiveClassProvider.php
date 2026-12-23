<?php

namespace App\Live;

use App\Models\LiveClass;
use App\Models\User;

/**
 * Boundary between the LMS and a streaming vendor. Nothing outside App\Live\Providers may
 * know about a vendor's URLs, tokens or payloads. To add a vendor, implement this interface
 * and register the class in config/lms.php.
 */
interface LiveClassProvider
{
    public function label(): string;

    /** Reserves a room and returns the vendor's id for it. */
    public function createRoom(LiveClass $liveClass): string;

    /** URL for one participant. It must never contain a host key or an API secret. */
    public function joinUrl(LiveClass $liveClass, User $user, bool $asHost): string;

    /** Called after a class is completed or cancelled. */
    public function closeRoom(LiveClass $liveClass): void;

    /** False when the vendor sends no join/leave events, so attendance stays unverified. */
    public function reportsAttendance(): bool;

    /**
     * Verifies authenticity and translates the payload.
     *
     * @param  array<string, string|null>  $headers  lower-case names
     * @return list<ProviderEvent>
     *
     * @throws InvalidWebhookException
     */
    public function parseWebhook(string $body, array $headers): array;
}
