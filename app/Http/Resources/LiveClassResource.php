<?php

namespace App\Http\Resources;

use App\Models\LiveClass;
use App\Services\LiveClassService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LiveClass */
class LiveClassResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'course' => $this->whenLoaded('course', fn () => $this->course->only('id', 'code', 'title')),
            'batch' => $this->whenLoaded('batch', fn () => $this->batch?->only('id', 'name')),
            'instructor' => $this->whenLoaded('instructor', fn () => $this->instructor->only('id', 'name')),
            'provider' => $this->provider,
            'status' => $this->status,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'actual_started_at' => $this->actual_started_at,
            'actual_ended_at' => $this->actual_ended_at,
            // The room id is never exposed. POST /join returns a URL when joining is allowed.
            'can_join' => app(LiveClassService::class)->isJoinable($this->resource),
            'recording_url' => $this->recording_url,
        ];
    }
}
