<?php

namespace App\Live\Providers;

use App\Live\InvalidWebhookException;
use App\Live\LiveClassProvider;
use App\Models\LiveClass;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * External-room integration. With the public meet.jit.si server, room names are unguessable
 * but not access-controlled, and there are no server-side events, so attendance cannot be
 * verified. With a self-hosted server and an app secret, each participant gets a short-lived
 * signed token for one room.
 */
class JitsiProvider implements LiveClassProvider
{
    public function label(): string
    {
        return 'Jitsi Meet (external room, no verified attendance)';
    }

    public function createRoom(LiveClass $liveClass): string
    {
        return 'lms-'.Str::lower(Str::random(32));
    }

    public function joinUrl(LiveClass $liveClass, User $user, bool $asHost): string
    {
        $url = 'https://'.config('lms.live.jitsi.domain').'/'.$liveClass->provider_room_id;

        if (config('lms.live.jitsi.app_secret')) {
            $url .= '?jwt='.$this->participantToken($liveClass, $user, $asHost);
        }

        return $url;
    }

    public function closeRoom(LiveClass $liveClass): void
    {
        // Jitsi rooms disappear when the last participant leaves; there is nothing to call.
    }

    public function reportsAttendance(): bool
    {
        return false;
    }

    public function parseWebhook(string $body, array $headers): array
    {
        throw new InvalidWebhookException('This provider does not send webhooks.');
    }

    private function participantToken(LiveClass $liveClass, User $user, bool $asHost): string
    {
        $encode = fn (array $part) => $this->base64Url(json_encode($part, JSON_THROW_ON_ERROR));

        $unsigned = $encode(['alg' => 'HS256', 'typ' => 'JWT']).'.'.$encode([
            'aud' => 'jitsi',
            'iss' => config('lms.live.jitsi.app_id'),
            'sub' => config('lms.live.jitsi.domain'),
            'room' => $liveClass->provider_room_id,
            'nbf' => now()->subSeconds(10)->timestamp,
            'exp' => now()->addMinutes(10)->timestamp,
            'context' => ['user' => ['id' => (string) $user->id, 'name' => $user->name, 'moderator' => $asHost]],
        ]);

        return $unsigned.'.'.$this->base64Url(
            hash_hmac('sha256', $unsigned, config('lms.live.jitsi.app_secret'), true)
        );
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
