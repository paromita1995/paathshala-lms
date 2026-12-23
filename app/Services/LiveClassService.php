<?php

namespace App\Services;

use App\Enums\LiveClassStatus;
use App\Exceptions\DomainRuleException;
use App\Live\ProviderRegistry;
use App\Models\Course;
use App\Models\LiveClass;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class LiveClassService
{
    public function __construct(
        private readonly ProviderRegistry $providers,
        private readonly AttendanceService $attendance,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function schedule(Course $course, array $data, User $actor): LiveClass
    {
        $liveClass = new LiveClass([...$data, 'course_id' => $course->id, 'status' => LiveClassStatus::Scheduled]);
        $this->assertInstructorAssigned($liveClass);

        // Outside the transaction, because a real vendor call is a slow HTTP request.
        $liveClass->provider_room_id = $this->providers->get($liveClass->provider)->createRoom($liveClass);

        return DB::transaction(function () use ($liveClass, $actor) {
            $this->assertInstructorFree($liveClass);
            $liveClass->save();
            $this->log($liveClass, null, LiveClassStatus::Scheduled, $actor);

            return $liveClass;
        });
    }

    /** @param array<string, mixed> $data validated input */
    public function reschedule(LiveClass $liveClass, array $data): LiveClass
    {
        return DB::transaction(function () use ($liveClass, $data) {
            $locked = $this->lock($liveClass);
            if ($locked->status !== LiveClassStatus::Scheduled) {
                throw new DomainRuleException('class_not_editable', 'Only a scheduled class can be edited.');
            }

            $locked->fill($data);
            $this->assertInstructorAssigned($locked);
            $this->assertInstructorFree($locked);
            $locked->save();

            return $locked;
        });
    }

    public function start(LiveClass $liveClass, User $actor): LiveClass
    {
        return $this->transition($liveClass, LiveClassStatus::Live, $actor, before: function (LiveClass $locked) {
            $opensAt = $locked->starts_at->subMinutes(config('lms.live.start_early_minutes'));
            if (now()->lt($opensAt)) {
                throw new DomainRuleException('too_early', 'A class can be started from '.config('lms.live.start_early_minutes').' minutes before its scheduled time.');
            }
            if (now()->gt($locked->ends_at)) {
                throw new DomainRuleException('class_expired', 'The scheduled time of this class is over.');
            }
            $locked->actual_started_at = now();
        });
    }

    public function complete(LiveClass $liveClass, ?User $actor, ?string $reason = null, ?CarbonInterface $endedAt = null): LiveClass
    {
        return $this->transition($liveClass, LiveClassStatus::Completed, $actor, $reason,
            before: fn (LiveClass $locked) => $locked->actual_ended_at = $endedAt ?? now(),
            after: fn (LiveClass $locked) => $this->attendance->finaliseRoster($locked),
        );
    }

    public function cancel(LiveClass $liveClass, ?User $actor, string $reason): LiveClass
    {
        return $this->transition($liveClass, LiveClassStatus::Cancelled, $actor, $reason);
    }

    public function attachRecording(LiveClass $liveClass, ?string $url): LiveClass
    {
        if ($liveClass->status !== LiveClassStatus::Completed) {
            throw new DomainRuleException('class_not_completed', 'A recording can be added after the class is completed.');
        }
        $liveClass->update(['recording_url' => $url]);

        return $liveClass;
    }

    /** Issues a join URL. The caller has already authorised "view" (student) or "manage" (host). */
    public function join(LiveClass $liveClass, User $user, bool $asHost): string
    {
        // Read again: the class may have been cancelled after the page was opened.
        $liveClass->refresh();

        if ($refusal = $this->joinRefusal($liveClass)) {
            throw new DomainRuleException(...$refusal);
        }

        if (! $asHost) {
            $this->attendance->recordLinkOpened($liveClass, $user);
        }

        return $this->providers->get($liveClass->provider)->joinUrl($liveClass, $user, $asHost);
    }

    public function isJoinable(LiveClass $liveClass): bool
    {
        return $this->joinRefusal($liveClass) === null;
    }

    /** Completes classes left open and cancels classes that never started. */
    public function closeOverdue(): int
    {
        $overrun = config('lms.live.overrun_minutes');
        $closed = 0;

        LiveClass::upcoming()->where('ends_at', '<', now()->subMinutes($overrun))
            ->lazyById(100)
            ->each(function (LiveClass $liveClass) use (&$closed, $overrun) {
                try {
                    $liveClass->status === LiveClassStatus::Live
                        ? $this->complete($liveClass, null, 'Closed automatically after the scheduled end', $liveClass->ends_at->addMinutes($overrun))
                        : $this->cancel($liveClass, null, 'The class was never started');
                    $closed++;
                } catch (DomainRuleException) {
                    // Someone changed the class at the same moment; their change stands.
                }
            });

        return $closed;
    }

    /** @return array{string, string}|null */
    private function joinRefusal(LiveClass $liveClass): ?array
    {
        return match (true) {
            $liveClass->status === LiveClassStatus::Cancelled => ['class_cancelled', 'This class was cancelled.'],
            $liveClass->status === LiveClassStatus::Completed => ['class_ended', 'This class has ended.'],
            $liveClass->status === LiveClassStatus::Scheduled => ['class_not_started', 'The instructor has not started this class yet.'],
            now()->gt($liveClass->ends_at->addMinutes(config('lms.live.overrun_minutes'))) => ['class_ended', 'This class has ended.'],
            default => null,
        };
    }

    private function transition(LiveClass $liveClass, LiveClassStatus $to, ?User $actor, ?string $reason = null, ?callable $before = null, ?callable $after = null): LiveClass
    {
        $updated = DB::transaction(function () use ($liveClass, $to, $actor, $reason, $before, $after) {
            $locked = $this->lock($liveClass);
            $from = $locked->status;

            if (! $from->canChangeTo($to)) {
                throw new DomainRuleException('invalid_transition', "A {$from->value} class cannot become {$to->value}.");
            }

            $before && $before($locked);
            $locked->status = $to;
            $locked->save();
            $this->log($locked, $from, $to, $actor, $reason);
            $after && $after($locked);

            return $locked;
        });

        if (in_array($to, [LiveClassStatus::Completed, LiveClassStatus::Cancelled], true)) {
            // The LMS state is already final. A vendor outage must not bring the class back.
            try {
                $this->providers->get($updated->provider)->closeRoom($updated);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $updated;
    }

    private function lock(LiveClass $liveClass): LiveClass
    {
        return LiveClass::whereKey($liveClass->id)->lockForUpdate()->firstOrFail();
    }

    private function log(LiveClass $liveClass, ?LiveClassStatus $from, LiveClassStatus $to, ?User $actor, ?string $reason = null): void
    {
        $liveClass->transitions()->create([
            'from_status' => $from, 'to_status' => $to, 'reason' => $reason, 'changed_by' => $actor?->id,
        ]);
    }

    /** The course lead may teach any class; a batch instructor only classes of that batch. */
    private function assertInstructorAssigned(LiveClass $liveClass): void
    {
        $liveClass->load(['course', 'batch']);

        if ($liveClass->instructor_id !== $liveClass->course->instructor_id
            && $liveClass->instructor_id !== $liveClass->batch?->instructor_id) {
            throw new DomainRuleException('instructor_not_assigned', 'The instructor is not assigned to this course or batch.', 422);
        }
    }

    private function assertInstructorFree(LiveClass $liveClass): void
    {
        // Serialises scheduling per instructor, so two overlapping requests cannot both pass.
        User::whereKey($liveClass->instructor_id)->lockForUpdate()->first();

        $clash = LiveClass::upcoming()
            ->where('instructor_id', $liveClass->instructor_id)
            ->whereKeyNot($liveClass->id ?? 0)
            ->where('starts_at', '<', $liveClass->ends_at)
            ->where('ends_at', '>', $liveClass->starts_at)
            ->exists();

        if ($clash) {
            throw new DomainRuleException('instructor_busy', 'The instructor already has a class at this time.');
        }
    }
}
