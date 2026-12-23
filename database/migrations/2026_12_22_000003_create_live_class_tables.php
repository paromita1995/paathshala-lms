<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            // NULL means the class is for every batch of the course.
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->foreignId('instructor_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('provider', 30);
            $table->string('provider_room_id', 100);
            $table->string('status', 20)->default('scheduled');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('actual_started_at')->nullable();
            $table->dateTime('actual_ended_at')->nullable();
            $table->string('recording_url', 2048)->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_room_id']);
            $table->foreign(['batch_id', 'course_id'])->references(['id', 'course_id'])->on('batches')->restrictOnDelete();
            $table->index(['course_id', 'batch_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
            $table->index(['instructor_id', 'starts_at']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE live_classes ADD CONSTRAINT live_classes_time_check CHECK (ends_at > starts_at)');
        }

        Schema::create('live_class_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('reason')->nullable();
            // NULL when the scheduler made the change.
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at');
        });

        // Append-only log. Attendance rows are always recalculated from it.
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20);   // link_opened | joined | left
            $table->string('source', 20); // lms | webhook
            $table->string('provider', 30)->nullable();
            $table->string('provider_event_id', 100)->nullable();
            // One per device/tab connection, so parallel connections are not counted twice.
            $table->string('connection_id', 100)->nullable();
            $table->dateTime('occurred_at');
            $table->dateTime('created_at');

            // Webhook redelivery is a no-op.
            $table->unique(['provider', 'provider_event_id']);
            $table->index(['live_class_id', 'student_id', 'occurred_at']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            // Batch at the time of the class. Later transfers do not rewrite it.
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->dateTime('first_joined_at')->nullable();
            $table->dateTime('last_left_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedSmallInteger('join_count')->default(0);
            $table->boolean('is_late')->default(false);
            $table->boolean('is_estimated')->default(false);
            $table->string('override_status', 20)->nullable();
            $table->string('override_note')->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['live_class_id', 'student_id']);
            $table->index(['student_id', 'live_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('live_class_transitions');
        Schema::dropIfExists('live_classes');
    }
};
