<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->dateTime('enrolled_at');
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            // 1 while active, NULL otherwise. Unique indexes ignore NULLs, so a student may
            // have many past enrolments in a course but the database allows one active row.
            $table->unsignedTinyInteger('active_flag')
                ->nullable()
                ->storedAs("case when status = 'active' then 1 else null end");
            $table->unique(['student_id', 'course_id', 'active_flag'], 'enrolments_one_active_unique');

            // Guarantees that the batch belongs to the same course.
            $table->foreign(['batch_id', 'course_id'])->references(['id', 'course_id'])->on('batches')->restrictOnDelete();
            $table->index(['course_id', 'status']);
            $table->index(['batch_id', 'status']);
        });

        Schema::create('enrolment_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrolment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // enrolled | transferred | status
            $table->foreignId('from_batch_id')->nullable()->constrained('batches')->nullOnDelete();
            $table->foreignId('to_batch_id')->nullable()->constrained('batches')->nullOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at');
        });

        Schema::create('lesson_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->dateTime('completed_at');

            $table->unique(['student_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_completions');
        Schema::dropIfExists('enrolment_changes');
        Schema::dropIfExists('enrolments');
    }
};
