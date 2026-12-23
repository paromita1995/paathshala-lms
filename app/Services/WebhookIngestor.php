<?php

namespace App\Services;

use App\Live\ProviderEvent;
use App\Live\ProviderRegistry;
use App\Models\LiveClass;
use Illuminate\Support\Facades\Log;

class WebhookIngestor
{
    public function __construct(
        private readonly ProviderRegistry $providers,
        private readonly AttendanceService $attendance,
    ) {}

    /**
     * @param  array<string, string|null>  $headers
     * @return array{stored: int, duplicate: int, ignored: int}
     */
    public function ingest(string $provider, string $body, array $headers): array
    {
        $result = ['stored' => 0, 'duplicate' => 0, 'ignored' => 0];

        foreach ($this->providers->get($provider)->parseWebhook($body, $headers) as $event) {
            $liveClass = LiveClass::firstWhere(['provider' => $provider, 'provider_room_id' => $event->roomId]);

            if (! $liveClass || ! $this->isParticipant($liveClass, $event)) {
                Log::notice('Ignored live class event', ['provider' => $provider, 'event' => $event->id]);
                $result['ignored']++;

                continue;
            }

            $stored = $this->attendance->recordProviderEvent($liveClass, $provider, $event);
            $result[$stored ? 'stored' : 'duplicate']++;
        }

        return $result;
    }

    /** Hosts, strangers and rooms that never started produce no attendance. */
    private function isParticipant(LiveClass $liveClass, ProviderEvent $event): bool
    {
        return $liveClass->actual_started_at !== null && (
            // A row already exists for someone who joined and was moved to another batch meanwhile.
            $liveClass->attendances()->where('student_id', $event->userId)->exists()
            || $liveClass->eligibleEnrolments()->where('student_id', $event->userId)->exists()
        );
    }
}
