<?php

namespace App\Http\Resources;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'instructor' => $this->whenLoaded('instructor', fn () => $this->instructor?->only('id', 'name')),
            'modules' => ModuleResource::collection($this->whenLoaded('modules')),
            'batches' => BatchResource::collection($this->whenLoaded('batches')),
            'progress' => $this->when($this->hasAttribute('progress'), fn () => $this->progress->toArray()),
        ];
    }
}
