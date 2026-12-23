<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'title', 'description', 'status', 'instructor_id'];

    protected function casts(): array
    {
        return ['status' => CourseStatus::class];
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('position')->orderBy('id');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Module::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class)->orderBy('name');
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    public function liveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class);
    }

    /** Row-level filter used by every course list. The single-record rule is CoursePolicy::view. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match ($user->role) {
            Role::Admin => null,
            Role::Instructor => $query->where(fn (Builder $q) => $q
                ->where('instructor_id', $user->id)
                ->orWhereHas('batches', fn (Builder $b) => $b->where('instructor_id', $user->id))),
            Role::Student => $query->where('status', CourseStatus::Active)
                ->whereHas('enrolments', fn (Builder $e) => $e
                    ->where('student_id', $user->id)
                    ->where('status', EnrolmentStatus::Active)),
        };
    }

    public function isLedBy(User $user): bool
    {
        return $user->isInstructor() && $this->instructor_id === $user->id;
    }
}
