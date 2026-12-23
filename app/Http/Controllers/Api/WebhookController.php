<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Live\InvalidWebhookException;
use App\Live\ProviderRegistry;
use App\Services\WebhookIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, ProviderRegistry $providers, WebhookIngestor $ingestor): JsonResponse
    {
        abort_unless(in_array($provider, $providers->keys(), true), 404);

        try {
            $result = $ingestor->ingest($provider, $request->getContent(), collect($request->headers->all())->map(fn ($v) => $v[0] ?? null)->all());
        } catch (InvalidWebhookException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        return response()->json($result, 202);
    }
}
