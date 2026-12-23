<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Attendance */
class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student' => $this->whenLoaded('student', fn () => $this->student->only('id', 'name', 'email')),
            'batch' => $this->whenLoaded('batch', fn () => $this->batch?->only('id', 'name')),
            'status' => $this->effectiveStatus(),
            'measured_status' => $this->status,
            'first_joined_at' => $this->first_joined_at,
            'last_left_at' => $this->last_left_at,
            'duration_seconds' => $this->duration_seconds,
            'join_count' => $this->join_count,
            'is_late' => $this->is_late,
            'is_estimated' => $this->is_estimated,
            'override_note' => $this->override_note,
        ];
    }
}
