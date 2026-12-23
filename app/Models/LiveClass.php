<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\LiveClassStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveClass extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id', 'batch_id', 'instructor_id', 'title', 'description', 'provider', 'provider_room_id', 'status',
        'starts_at', 'ends_at', 'actual_started_at', 'actual_ended_at', 'recording_url',
    ];

    // Anyone who knows the room id could enter a public room, so it is never serialised.
    protected $hidden = ['provider_room_id'];

    protected function casts(): array
    {
        return [
            'status' => LiveClassStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'actual_started_at' => 'datetime',
            'actual_ended_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function transitions(): HasMany
    {
        return $this->hasMany(LiveClassTransition::class)->orderBy('id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceEvents(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    /** Active enrolments this class is aimed at right now. */
    public function eligibleEnrolments(): Builder
    {
        return Enrolment::query()->active()
            ->where('course_id', $this->course_id)
            ->when($this->batch_id, fn (Builder $q) => $q->where('batch_id', $this->batch_id));
    }

    /**
     * Students see classes for their current batch or for the whole course. After a batch
     * transfer they also keep past classes that they have an attendance row for.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match ($user->role) {
            Role::Admin => null,
            Role::Instructor => $query->where(fn (Builder $q) => $q
                ->where('live_classes.instructor_id', $user->id)
                ->orWhereHas('course', fn (Builder $c) => $c->where('instructor_id', $user->id))
                ->orWhereHas('batch', fn (Builder $b) => $b->where('instructor_id', $user->id))),
            Role::Student => $query
                ->whereHas('course', fn (Builder $c) => $c->where('status', CourseStatus::Active))
                ->whereExists(fn ($e) => $e->selectRaw('1')->from('enrolments')
                    ->whereColumn('enrolments.course_id', 'live_classes.course_id')
                    ->where('enrolments.student_id', $user->id)
                    ->where('enrolments.status', EnrolmentStatus::Active->value)
                    ->where(fn ($w) => $w
                        ->whereNull('live_classes.batch_id')
                        ->orWhereColumn('enrolments.batch_id', 'live_classes.batch_id')
                        ->orWhere(fn ($past) => $past
                            ->whereIn('live_classes.status', [LiveClassStatus::Completed->value, LiveClassStatus::Cancelled->value])
                            ->whereExists(fn ($a) => $a->selectRaw('1')->from('attendances')
                                ->whereColumn('attendances.live_class_id', 'live_classes.id')
                                ->where('attendances.student_id', $user->id))))),
        };
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->whereIn('live_classes.status', [LiveClassStatus::Scheduled, LiveClassStatus::Live]);
    }

    public function scopePast(Builder $query): void
    {
        $query->whereIn('live_classes.status', [LiveClassStatus::Completed, LiveClassStatus::Cancelled]);
    }
}
