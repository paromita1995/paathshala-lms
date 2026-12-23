<?php

namespace App\Live\Providers;

use App\Live\InvalidWebhookException;
use App\Live\LiveClassProvider;
use App\Live\ProviderEvent;
use App\Models\AttendanceEvent;
use App\Models\LiveClass;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * MOCK: a stand-in vendor for development and demos. It carries no audio or video. It behaves
 * like a real vendor at the boundary: participant tickets in the URL, and signed, retryable
 * webhooks (HMAC-SHA256 over "timestamp.body") for joins and leaves.
 */
class MockProvider implements LiveClassProvider
{
    public function label(): string
    {
        return 'Mock provider (demo room, signed webhooks)';
    }

    public function createRoom(LiveClass $liveClass): string
    {
        return 'mock_'.Str::uuid();
    }

    public function joinUrl(LiveClass $liveClass, User $user, bool $asHost): string
    {
        return route('mock-room.show', ['ticket' => Crypt::encryptString(json_encode([
            'room' => $liveClass->provider_room_id,
            'user' => $user->id,
            'name' => $user->name,
            'host' => $asHost,
            'exp' => $liveClass->ends_at->addMinutes(config('lms.live.overrun_minutes'))->timestamp,
        ], JSON_THROW_ON_ERROR))]);
    }

    public function closeRoom(LiveClass $liveClass): void
    {
        // The mock room reads the class status on every request.
    }

    public function reportsAttendance(): bool
    {
        return true;
    }

    public function parseWebhook(string $body, array $headers): array
    {
        $timestamp = (string) ($headers['x-mock-timestamp'] ?? '');
        $signature = (string) ($headers['x-mock-signature'] ?? '');

        if (! ctype_digit($timestamp)
            || abs(now()->timestamp - (int) $timestamp) > config('lms.live.webhook_tolerance_seconds')
            || ! hash_equals($this->sign($timestamp, $body), $signature)) {
            throw new InvalidWebhookException('Invalid webhook signature.');
        }

        $payload = Validator::make((array) json_decode($body, true), [
            'events' => ['required', 'array', 'max:500'],
            'events.*.id' => ['required', 'string', 'max:100'],
            'events.*.type' => ['required', 'string'],
            'events.*.room_id' => ['required', 'string'],
            'events.*.participant.external_id' => ['required', 'integer'],
            'events.*.participant.connection_id' => ['required', 'string', 'max:100'],
            'events.*.occurred_at' => ['required', 'date'],
        ])->validate();

        $types = ['participant.joined' => AttendanceEvent::JOINED, 'participant.left' => AttendanceEvent::LEFT];

        return collect($payload['events'])
            ->filter(fn (array $event) => isset($types[$event['type']]))
            ->map(fn (array $event) => new ProviderEvent(
                id: $event['id'],
                type: $types[$event['type']],
                roomId: $event['room_id'],
                userId: (int) $event['participant']['external_id'],
                connectionId: $event['participant']['connection_id'],
                occurredAt: CarbonImmutable::parse($event['occurred_at'])->utc(),
            ))
            ->values()->all();
    }

    /** @return array{room: string, user: int, name: string, host: bool, exp: int}|null */
    public function readTicket(string $ticket): ?array
    {
        try {
            $data = json_decode(Crypt::decryptString($ticket), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($data) && ($data['exp'] ?? 0) >= now()->timestamp ? $data : null;
    }

    /**
     * Builds what the vendor's servers would send.
     *
     * @return array{body: string, headers: array<string, string>}
     */
    public function buildWebhook(string $roomId, int $userId, string $type, string $connectionId, CarbonImmutable $at, ?string $eventId = null): array
    {
        $body = json_encode(['events' => [[
            'id' => $eventId ?? (string) Str::uuid(),
            'type' => $type,
            'room_id' => $roomId,
            'participant' => ['external_id' => $userId, 'connection_id' => $connectionId],
            'occurred_at' => $at->toIso8601ZuluString(),
        ]]], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;

        return ['body' => $body, 'headers' => [
            'x-mock-timestamp' => $timestamp,
            'x-mock-signature' => $this->sign($timestamp, $body),
        ]];
    }

    private function sign(string $timestamp, string $body): string
    {
        $secret = config('lms.live.mock.webhook_secret')
            ?: throw new RuntimeException('LIVE_MOCK_WEBHOOK_SECRET is not set.');

        return hash_hmac('sha256', "$timestamp.$body", $secret);
    }
}
