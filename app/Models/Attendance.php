<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'live_class_id', 'student_id', 'batch_id', 'status', 'first_joined_at', 'last_left_at', 'duration_seconds',
        'join_count', 'is_late', 'is_estimated', 'override_status', 'override_note', 'overridden_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'override_status' => AttendanceStatus::class,
            'first_joined_at' => 'datetime',
            'last_left_at' => 'datetime',
            'is_late' => 'boolean',
            'is_estimated' => 'boolean',
        ];
    }

    public function liveClass(): BelongsTo
    {
        return $this->belongsTo(LiveClass::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /** An instructor's correction wins, and the measured status is kept next to it. */
    public function effectiveStatus(): AttendanceStatus
    {
        return $this->override_status ?? $this->status;
    }
}
