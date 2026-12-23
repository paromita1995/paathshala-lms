<?php

namespace App\Http\Controllers\Web;

use App\Enums\LiveClassStatus;
use App\Http\Controllers\Controller;
use App\Live\Providers\MockProvider;
use App\Models\LiveClass;
use App\Services\WebhookIngestor;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Plays the vendor in demos. It knows only the ticket, never the LMS session, and reports
 * joins and leaves through the same signed webhook path that a real vendor would use.
 * Routes exist only while the mock provider is enabled.
 */
class MockRoomController extends Controller
{
    public function __construct(private readonly MockProvider $provider) {}

    public function show(Request $request): View
    {
        $ticket = $this->provider->readTicket($request->string('ticket')->value());
        abort_if($ticket === null, 403, 'This room link is invalid or has expired.');

        return view('mock-room', ['ticket' => $ticket, 'class' => $this->room($ticket)]);
    }

    public function event(Request $request, WebhookIngestor $ingestor): JsonResponse
    {
        $data = $request->validate([
            'ticket' => ['required', 'string'],
            'type' => ['required', 'in:participant.joined,participant.left'],
            'connection_id' => ['required', 'uuid'],
        ]);
        $ticket = $this->provider->readTicket($data['ticket']);
        abort_if($ticket === null, 403);

        $open = $this->room($ticket)->status === LiveClassStatus::Live;
        if (! $open && $data['type'] === 'participant.joined') {
            return response()->json(['message' => 'The host has closed this room.'], 409);
        }

        // Called in-process, because the single-threaded dev server cannot call itself over HTTP.
        $webhook = $this->provider->buildWebhook($ticket['room'], $ticket['user'], $data['type'], $data['connection_id'], CarbonImmutable::now());

        return response()->json($ingestor->ingest('mock', $webhook['body'], $webhook['headers']));
    }

    /** @param array{room: string} $ticket */
    private function room(array $ticket): LiveClass
    {
        return LiveClass::where(['provider' => 'mock', 'provider_room_id' => $ticket['room']])->firstOrFail();
    }
}
