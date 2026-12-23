<?php

namespace App\Http\Resources;

use App\Models\Enrolment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Enrolment */
class EnrolmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'student' => $this->whenLoaded('student', fn () => $this->student->only('id', 'name', 'email')),
            'course' => $this->whenLoaded('course', fn () => $this->course->only('id', 'code', 'title')),
            'batch' => $this->whenLoaded('batch', fn () => $this->batch?->only('id', 'name')),
            'enrolled_at' => $this->enrolled_at,
            'ended_at' => $this->ended_at,
            'progress' => $this->when($this->hasAttribute('progress'), fn () => $this->progress->toArray()),
            'attendance' => $this->when($this->hasAttribute('attendance'), fn () => $this->attendance),
        ];
    }
}
