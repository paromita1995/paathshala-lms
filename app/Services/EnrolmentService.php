<?php

namespace App\Services;

use App\Enums\CourseStatus;
use App\Enums\EnrolmentStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class EnrolmentService
{
    public function enrol(User $student, Course $course, ?Batch $batch, User $actor): Enrolment
    {
        if (! $student->isStudent() || ! $student->is_active) {
            throw new DomainRuleException('not_a_student', 'Only an active student account can be enrolled.', 422);
        }
        if ($course->status === CourseStatus::Archived) {
            throw new DomainRuleException('course_archived', 'An archived course does not accept enrolments.');
        }

        try {
            return DB::transaction(function () use ($student, $course, $batch, $actor) {
                $open = Enrolment::where(['student_id' => $student->id, 'course_id' => $course->id])
                    ->where('status', '!=', EnrolmentStatus::Cancelled)
                    ->first();
                if ($open?->status === EnrolmentStatus::Active) {
                    $this->refuseDuplicate();
                }
                if ($open) {
                    throw new DomainRuleException('enrolment_inactive', 'This student has a paused enrolment. Make it active instead.');
                }

                $this->reserveSeat($batch, $course);

                $enrolment = Enrolment::create([
                    'student_id' => $student->id,
                    'course_id' => $course->id,
                    'batch_id' => $batch?->id,
                    'status' => EnrolmentStatus::Active,
                    'enrolled_at' => now(),
                ]);
                $enrolment->changes()->create([
                    'type' => 'enrolled', 'to_batch_id' => $batch?->id,
                    'to_status' => EnrolmentStatus::Active->value, 'changed_by' => $actor->id,
                ]);

                return $enrolment;
            });
        } catch (UniqueConstraintViolationException) {
            // Two requests at the same time: the unique index stopped the second one.
            $this->refuseDuplicate();
        }
    }

    /** Moves a student to another batch of the same course. Progress and attendance stay untouched. */
    public function transfer(Enrolment $enrolment, Batch $batch, ?string $reason, User $actor): Enrolment
    {
        return DB::transaction(function () use ($enrolment, $batch, $reason, $actor) {
            $locked = Enrolment::whereKey($enrolment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== EnrolmentStatus::Active) {
                throw new DomainRuleException('enrolment_not_active', 'Only an active enrolment can be moved.');
            }
            if ($locked->batch_id === $batch->id) {
                throw new DomainRuleException('same_batch', 'The student is already in this batch.');
            }
            $this->reserveSeat($batch, $locked->course);

            $locked->changes()->create([
                'type' => 'transferred', 'from_batch_id' => $locked->batch_id, 'to_batch_id' => $batch->id,
                'reason' => $reason, 'changed_by' => $actor->id,
            ]);
            $locked->update(['batch_id' => $batch->id]);

            return $locked;
        });
    }

    public function changeStatus(Enrolment $enrolment, EnrolmentStatus $to, ?string $reason, User $actor): Enrolment
    {
        return DB::transaction(function () use ($enrolment, $to, $reason, $actor) {
            $locked = Enrolment::whereKey($enrolment->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canChangeTo($to)) {
                throw new DomainRuleException('invalid_transition', "A {$from->value} enrolment cannot become {$to->value}.");
            }
            if ($to === EnrolmentStatus::Active) {
                $this->reserveSeat($locked->batch, $locked->course);
            }

            $locked->changes()->create([
                'type' => 'status', 'from_status' => $from->value, 'to_status' => $to->value,
                'reason' => $reason, 'changed_by' => $actor->id,
            ]);
            $locked->update(['status' => $to, 'ended_at' => $to === EnrolmentStatus::Active ? null : now()]);

            return $locked;
        });
    }

    /** Must run inside a transaction: the lock on the batch keeps the seat count correct. */
    private function reserveSeat(?Batch $batch, Course $course): void
    {
        if (! $batch) {
            return;
        }
        if ($batch->course_id !== $course->id) {
            throw new DomainRuleException('wrong_batch', 'The batch belongs to another course.', 422);
        }

        $locked = Batch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
        if ($locked->capacity !== null && $locked->activeEnrolments()->count() >= $locked->capacity) {
            throw new DomainRuleException('batch_full', 'This batch is full.');
        }
    }

    private function refuseDuplicate(): never
    {
        throw new DomainRuleException('already_enrolled', 'This student is already enrolled in this course.');
    }
}
