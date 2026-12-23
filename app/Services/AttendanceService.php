<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LiveClassStatus;
use App\Exceptions\DomainRuleException;
use App\Live\ProviderEvent;
use App\Models\Attendance;
use App\Models\AttendanceEvent;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private readonly AttendanceCalculator $calculator) {}

    /** The student opened the join link. Kept as evidence, but it proves no attendance. */
    public function recordLinkOpened(LiveClass $liveClass, User $student): void
    {
        DB::transaction(function () use ($liveClass, $student) {
            $liveClass = $this->lock($liveClass);
            $this->rowFor($liveClass, $student->id);

            $liveClass->attendanceEvents()->create([
                'student_id' => $student->id,
                'type' => AttendanceEvent::LINK_OPENED,
                'source' => 'lms',
                'occurred_at' => now(),
            ]);
        });
    }

    /** @return bool false when this event was already stored (webhook redelivery) */
    public function recordProviderEvent(LiveClass $liveClass, string $provider, ProviderEvent $event): bool
    {
        try {
            DB::transaction(function () use ($liveClass, $provider, $event) {
                $liveClass = $this->lock($liveClass);
                $liveClass->attendanceEvents()->create([
                    'student_id' => $event->userId,
                    'type' => $event->type,
                    'source' => 'webhook',
                    'provider' => $provider,
                    'provider_event_id' => $event->id,
                    'connection_id' => $event->connectionId,
                    'occurred_at' => $event->occurredAt,
                ]);
                $this->recalculate($liveClass, $event->userId);
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    /** Called when a class is completed: adds absentees and closes open connections. */
    public function finaliseRoster(LiveClass $liveClass): void
    {
        $now = now();
        $liveClass->eligibleEnrolments()->select(['student_id', 'batch_id'])->toBase()
            ->get()
            ->chunk(500)
            ->each(fn ($chunk) => Attendance::insertOrIgnore($chunk->map(fn ($enrolment) => [
                'live_class_id' => $liveClass->id,
                'student_id' => $enrolment->student_id,
                'batch_id' => $enrolment->batch_id,
                'status' => AttendanceStatus::Absent->value,
                'created_at' => $now,
                'updated_at' => $now,
            ])->values()->all()));

        $liveClass->attendanceEvents()->where('type', AttendanceEvent::JOINED)
            ->distinct()->pluck('student_id')
            ->each(fn (int $studentId) => $this->recalculate($liveClass, $studentId));
    }

    public function override(Attendance $attendance, ?AttendanceStatus $status, ?string $note, User $actor): void
    {
        if ($attendance->liveClass->status !== LiveClassStatus::Completed) {
            throw new DomainRuleException('class_not_completed', 'Attendance can be corrected after the class is completed.');
        }

        $attendance->update([
            'override_status' => $status,
            'override_note' => $status ? $note : null,
            'overridden_by' => $status ? $actor->id : null,
        ]);
    }

    /** Callers hold the lock on the class row. */
    private function recalculate(LiveClass $liveClass, int $studentId): void
    {
        $summary = $this->calculator->calculate(
            $liveClass->attendanceEvents()->where('student_id', $studentId)->get(),
            $liveClass->actual_started_at,
            $liveClass->actual_ended_at,
        );

        $this->rowFor($liveClass, $studentId)->update([
            'status' => $this->statusFor($liveClass, $summary->durationSeconds, $summary->joinCount),
            'first_joined_at' => $summary->firstJoinedAt,
            'last_left_at' => $summary->lastLeftAt,
            'duration_seconds' => $summary->durationSeconds,
            'join_count' => $summary->joinCount,
            'is_estimated' => $summary->isEstimated,
            'is_late' => $summary->firstJoinedAt !== null && $summary->firstJoinedAt->gt(
                $liveClass->starts_at->max($liveClass->actual_started_at ?? $liveClass->starts_at)
                    ->addMinutes(config('lms.attendance.late_after_minutes'))
            ),
        ]);
    }

    /**
     * Must be the first query of the transaction. Parallel webhooks of one class take turns, so
     * each recalculation sees every earlier event and the current start and end of the class.
     */
    private function lock(LiveClass $liveClass): LiveClass
    {
        return LiveClass::whereKey($liveClass->id)->lockForUpdate()->firstOrFail();
    }

    private function statusFor(LiveClass $liveClass, int $seconds, int $joins): AttendanceStatus
    {
        if ($joins === 0) {
            return AttendanceStatus::Unverified;
        }

        $length = $liveClass->actual_started_at && $liveClass->actual_ended_at
            ? $liveClass->actual_started_at->diffInSeconds($liveClass->actual_ended_at)
            : $liveClass->starts_at->diffInSeconds($liveClass->ends_at);

        return $seconds > 0 && $seconds >= $length * config('lms.attendance.present_percent') / 100
            ? AttendanceStatus::Present
            : AttendanceStatus::Partial;
    }

    /** One row per student and class. createOrFirst relies on the unique index, not on a prior read. */
    private function rowFor(LiveClass $liveClass, int $studentId): Attendance
    {
        return Attendance::firstWhere(['live_class_id' => $liveClass->id, 'student_id' => $studentId])
            ?? Attendance::createOrFirst(
                ['live_class_id' => $liveClass->id, 'student_id' => $studentId],
                [
                    'batch_id' => Enrolment::active()
                        ->where(['student_id' => $studentId, 'course_id' => $liveClass->course_id])
                        ->value('batch_id'),
                    'status' => AttendanceStatus::Unverified,
                ],
            );
    }
}
