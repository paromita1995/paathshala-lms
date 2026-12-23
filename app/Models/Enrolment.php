<?php

namespace App\Models;

use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrolment extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'course_id', 'batch_id', 'status', 'enrolled_at', 'ended_at'];

    protected $hidden = ['active_flag'];

    protected function casts(): array
    {
        return ['status' => EnrolmentStatus::class, 'enrolled_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(EnrolmentChange::class)->orderByDesc('id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', EnrolmentStatus::Active);
    }

    /** A batch instructor sees only their batch; the course lead sees the whole course. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match ($user->role) {
            Role::Admin => null,
            Role::Instructor => $query->where(fn (Builder $q) => $q
                ->whereHas('course', fn (Builder $c) => $c->where('instructor_id', $user->id))
                ->orWhereHas('batch', fn (Builder $b) => $b->where('instructor_id', $user->id))),
            Role::Student => $query->where('student_id', $user->id),
        };
    }
}
