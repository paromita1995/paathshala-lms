<?php

namespace Tests\Feature;

use App\Enums\EnrolmentStatus;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrolmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->student = User::factory()->create();
        $this->course = Course::factory()->create();
    }

    private function enrol(array $extra = [])
    {
        return $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/enrolments', [
            'student_id' => $this->student->id, 'course_id' => $this->course->id, ...$extra,
        ]);
    }

    public function test_second_active_enrolment_is_refused(): void
    {
        $this->enrol()->assertCreated();
        $this->enrol()->assertConflict()->assertJson(['code' => 'already_enrolled']);

        $this->assertDatabaseCount('enrolments', 1);
    }

    public function test_database_itself_blocks_a_duplicate_active_enrolment(): void
    {
        $row = ['student_id' => $this->student->id, 'course_id' => $this->course->id];
        Enrolment::factory()->create($row);

        $this->expectException(UniqueConstraintViolationException::class);
        Enrolment::factory()->create($row);
    }

    public function test_student_can_return_after_cancellation_and_history_is_kept(): void
    {
        $id = $this->enrol()->json('data.id');
        $this->postJson("/api/v1/enrolments/$id/status", ['status' => 'cancelled'])->assertOk();
        $this->enrol()->assertCreated();

        $this->assertDatabaseCount('enrolments', 2);
        $this->postJson("/api/v1/enrolments/$id/status", ['status' => 'active'])->assertConflict();
    }

    public function test_paused_enrolment_must_be_reactivated_instead_of_duplicated(): void
    {
        $id = $this->enrol()->json('data.id');
        $this->postJson("/api/v1/enrolments/$id/status", ['status' => 'inactive'])->assertOk();

        $this->enrol()->assertConflict()->assertJson(['code' => 'enrolment_inactive']);
        $this->postJson("/api/v1/enrolments/$id/status", ['status' => 'active'])->assertOk();
    }

    public function test_batch_must_belong_to_the_course(): void
    {
        $foreign = Batch::factory()->create();

        $this->enrol(['batch_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('batch_id');

        // The composite foreign key says the same, even without the application.
        $this->expectException(QueryException::class);
        Enrolment::factory()->create(['course_id' => $this->course->id, 'batch_id' => $foreign->id]);
    }

    public function test_full_batch_refuses_enrolment_and_transfer(): void
    {
        $full = Batch::factory()->create(['course_id' => $this->course->id, 'capacity' => 1]);
        Enrolment::factory()->create(['course_id' => $this->course->id, 'batch_id' => $full->id]);

        $this->enrol(['batch_id' => $full->id])->assertConflict()->assertJson(['code' => 'batch_full']);
        $id = $this->enrol()->json('data.id');
        $this->postJson("/api/v1/enrolments/$id/transfer", ['batch_id' => $full->id])->assertConflict();
        $this->assertNull(Enrolment::find($id)->batch_id);
    }

    public function test_only_administrators_manage_enrolments(): void
    {
        $body = ['student_id' => $this->student->id, 'course_id' => $this->course->id];

        $this->actingAs($this->student, 'sanctum')->postJson('/api/v1/enrolments', $body)->assertForbidden();
        $this->actingAs($this->course->instructor, 'sanctum')->postJson('/api/v1/enrolments', $body)->assertForbidden();
    }

    public function test_student_sees_only_their_own_enrolments(): void
    {
        $mine = Enrolment::factory()->create(['student_id' => $this->student->id, 'course_id' => $this->course->id]);
        $other = Enrolment::factory()->create(['course_id' => $this->course->id]);
        $this->actingAs($this->student, 'sanctum');

        $this->getJson('/api/v1/enrolments')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->getJson("/api/v1/enrolments/{$other->id}")->assertNotFound();
        $this->getJson("/api/v1/courses/{$this->course->id}/students")->assertForbidden();
    }

    public function test_batch_instructor_sees_only_students_of_that_batch(): void
    {
        $instructor = User::factory()->instructor()->create();
        [$mine, $other] = [
            Batch::factory()->create(['course_id' => $this->course->id, 'instructor_id' => $instructor->id]),
            Batch::factory()->create(['course_id' => $this->course->id]),
        ];
        $visible = Enrolment::factory()->create(['course_id' => $this->course->id, 'batch_id' => $mine->id]);
        Enrolment::factory()->create(['course_id' => $this->course->id, 'batch_id' => $other->id]);

        $this->actingAs($instructor, 'sanctum')->getJson("/api/v1/courses/{$this->course->id}/students")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->id);
        $this->actingAs($this->course->instructor, 'sanctum')->getJson("/api/v1/courses/{$this->course->id}/students")
            ->assertJsonCount(2, 'data');
        $this->actingAs(User::factory()->instructor()->create(), 'sanctum')
            ->getJson("/api/v1/courses/{$this->course->id}/students")->assertNotFound();
    }

    public function test_student_search_stays_inside_the_course(): void
    {
        $inside = User::factory()->create(['name' => 'Tuhin Roy', 'email' => 'a@x.test']);
        $outside = User::factory()->create(['name' => 'Tuhin Bose', 'email' => 'b@x.test']);
        Enrolment::factory()->create(['student_id' => $inside->id, 'course_id' => $this->course->id]);
        Enrolment::factory()->create(['student_id' => $outside->id]);

        $this->actingAs($this->admin, 'sanctum')->getJson("/api/v1/courses/{$this->course->id}/students?q=tuhin")
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.student.name', 'Tuhin Roy');
    }

    public function test_status_enum_values_match_the_generated_column(): void
    {
        // The generated column compares with the literal 'active'.
        $this->assertSame('active', EnrolmentStatus::Active->value);
    }
}
