<?php

namespace Tests\Feature;

use App\Enums\LiveClassStatus;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\EnrolmentService;
use App\Services\LiveClassService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveClassTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->student = User::factory()->create();
        $this->course = Course::factory()->create();
        $this->batch = Batch::factory()->create(['course_id' => $this->course->id]);
        Enrolment::factory()->create(['student_id' => $this->student->id, 'course_id' => $this->course->id, 'batch_id' => $this->batch->id]);
    }

    private function liveClass(array $attributes = [], bool $live = false): LiveClass
    {
        $factory = LiveClass::factory();

        return ($live ? $factory->live() : $factory)->create(['course_id' => $this->course->id, 'batch_id' => $this->batch->id, ...$attributes]);
    }

    public function test_student_joins_a_live_class_of_their_batch(): void
    {
        $class = $this->liveClass(live: true);

        $url = $this->actingAs($this->student, 'sanctum')->postJson("/api/v1/live-classes/{$class->id}/join")
            ->assertOk()->json('join_url');

        $this->assertStringContainsString('/mock-room?ticket=', $url);
        // Opening the link is stored as exactly that, not as attendance.
        $this->assertDatabaseHas('attendances', ['student_id' => $this->student->id, 'status' => 'unverified', 'duration_seconds' => 0]);
    }

    public function test_student_cannot_see_or_join_a_class_of_another_course_or_batch(): void
    {
        $otherCourse = LiveClass::factory()->live()->create();
        $otherBatch = $this->liveClass(['batch_id' => Batch::factory()->create(['course_id' => $this->course->id])->id], live: true);
        $this->actingAs($this->student, 'sanctum');

        foreach ([$otherCourse, $otherBatch] as $class) {
            $this->getJson("/api/v1/live-classes/{$class->id}")->assertNotFound();
            $this->postJson("/api/v1/live-classes/{$class->id}/join")->assertNotFound();
        }
        $this->getJson('/api/v1/live-classes')->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_join_is_refused_before_start_and_after_the_overrun_period(): void
    {
        $class = $this->liveClass();
        $this->actingAs($this->student, 'sanctum');
        $this->postJson("/api/v1/live-classes/{$class->id}/join")->assertConflict()->assertJson(['code' => 'class_not_started']);

        $live = $this->liveClass(live: true);
        $this->travel(91)->minutes();
        $this->postJson("/api/v1/live-classes/{$live->id}/join")->assertConflict()->assertJson(['code' => 'class_ended']);
    }

    public function test_cancelled_class_cannot_be_joined_and_stays_in_the_history(): void
    {
        $class = $this->liveClass(['title' => 'Graph theory', 'starts_at' => now()->addMinutes(5)]);

        $this->actingAs($this->course->instructor, 'sanctum')
            ->postJson("/api/v1/live-classes/{$class->id}/cancel", ['reason' => 'Instructor is ill'])->assertOk();

        $this->actingAs($this->student, 'sanctum')->postJson("/api/v1/live-classes/{$class->id}/join")
            ->assertConflict()->assertJson(['code' => 'class_cancelled'])->assertJsonMissingPath('join_url');
        $this->getJson("/api/v1/live-classes/{$class->id}")->assertJsonPath('data.can_join', false);

        $this->actingAs($this->student);
        $this->get('/live-classes?when=past')->assertOk()->assertSee('Graph theory')->assertSee('Cancelled');
        $this->get("/live-classes/{$class->id}")->assertOk()->assertSee('Instructor is ill')
            ->assertDontSee(route('live.join', $class));
        $this->assertDatabaseHas('live_class_transitions', ['live_class_id' => $class->id, 'from_status' => 'scheduled', 'to_status' => 'cancelled']);
    }

    public function test_final_states_and_skipped_steps_are_refused(): void
    {
        $this->actingAs($this->course->instructor, 'sanctum');
        $class = $this->liveClass(['starts_at' => now()->addMinutes(5)]);

        $this->postJson("/api/v1/live-classes/{$class->id}/complete")->assertConflict()->assertJson(['code' => 'invalid_transition']);
        $this->postJson("/api/v1/live-classes/{$class->id}/start")->assertOk();
        $this->postJson("/api/v1/live-classes/{$class->id}/cancel", ['reason' => 'x'])->assertConflict();
        $this->postJson("/api/v1/live-classes/{$class->id}/complete")->assertOk();
        $this->postJson("/api/v1/live-classes/{$class->id}/start")->assertConflict();
    }

    public function test_class_cannot_be_started_long_before_its_time(): void
    {
        $class = $this->liveClass(['starts_at' => now()->addMinutes(16)]);

        $this->actingAs($this->course->instructor, 'sanctum')
            ->postJson("/api/v1/live-classes/{$class->id}/start")->assertConflict()->assertJson(['code' => 'too_early']);
    }

    public function test_only_assigned_staff_manage_a_class(): void
    {
        $class = $this->liveClass(['starts_at' => now()->addMinutes(5)]);

        $this->actingAs($this->student, 'sanctum')->postJson("/api/v1/live-classes/{$class->id}/start")->assertForbidden();
        $this->actingAs($this->student, 'sanctum')->getJson("/api/v1/live-classes/{$class->id}/attendance")->assertForbidden();
        $this->actingAs(User::factory()->instructor()->create(), 'sanctum')
            ->postJson("/api/v1/live-classes/{$class->id}/start")->assertNotFound();
        $this->assertSame(LiveClassStatus::Scheduled, $class->refresh()->status);
    }

    public function test_batch_transfer_switches_upcoming_classes_and_keeps_attendance_history(): void
    {
        $newBatch = Batch::factory()->create(['course_id' => $this->course->id]);
        $admin = User::factory()->admin()->create();
        $service = app(LiveClassService::class);

        $attended = $this->liveClass(live: true);
        $service->join($attended, $this->student, asHost: false);
        $this->travel(30)->minutes();
        $service->complete($attended, $admin);
        $oldUpcoming = $this->liveClass();
        $newUpcoming = $this->liveClass(['batch_id' => $newBatch->id]);

        app(EnrolmentService::class)->transfer($this->student->enrolments()->first(), $newBatch, null, $admin);
        $this->actingAs($this->student, 'sanctum');

        $this->getJson("/api/v1/courses/{$this->course->id}")->assertOk();
        $this->getJson('/api/v1/live-classes')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $newUpcoming->id);
        $this->getJson("/api/v1/live-classes/{$oldUpcoming->id}")->assertNotFound();
        $this->getJson('/api/v1/live-classes?when=past')->assertJsonPath('data.0.id', $attended->id);
        $this->assertDatabaseHas('attendances', ['live_class_id' => $attended->id, 'student_id' => $this->student->id, 'batch_id' => $this->batch->id]);

        // A class that the old batch holds after the move does not count against the student.
        $oldUpcoming->update(['status' => LiveClassStatus::Live, 'actual_started_at' => now()]);
        $service->complete($oldUpcoming, $admin);
        $this->assertDatabaseMissing('attendances', ['live_class_id' => $oldUpcoming->id, 'student_id' => $this->student->id]);
    }

    public function test_recording_is_limited_to_enrolled_students_and_completed_classes(): void
    {
        $class = $this->liveClass(live: true);
        $body = ['recording_url' => 'https://example.com/rec/1'];
        $this->actingAs($this->course->instructor, 'sanctum');
        $this->putJson("/api/v1/live-classes/{$class->id}/recording", $body)->assertConflict();
        $this->postJson("/api/v1/live-classes/{$class->id}/complete")->assertOk();
        $this->putJson("/api/v1/live-classes/{$class->id}/recording", $body)->assertOk();

        $this->actingAs($this->student, 'sanctum')->getJson("/api/v1/live-classes/{$class->id}")
            ->assertJsonPath('data.recording_url', $body['recording_url']);
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson("/api/v1/live-classes/{$class->id}")->assertNotFound();
    }

    public function test_schedule_input_is_read_in_the_users_time_zone_and_stored_in_utc(): void
    {
        $this->travelTo('2027-01-10 00:00:00');

        $this->actingAs($this->course->instructor)->post("/courses/{$this->course->id}/live-classes", [
            'title' => 'Morning class', 'batch_id' => $this->batch->id, 'starts_at' => '2027-01-11T10:00', 'ends_at' => '2027-01-11T11:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('live_classes', ['title' => 'Morning class', 'starts_at' => '2027-01-11 04:30:00', 'ends_at' => '2027-01-11 05:30:00']);
    }

    public function test_instructor_cannot_be_double_booked_or_teach_an_unassigned_batch(): void
    {
        $this->liveClass();
        $body = ['title' => 'Clash', 'batch_id' => $this->batch->id, 'starts_at' => now()->addMinutes(90)->toIso8601String(), 'ends_at' => now()->addMinutes(150)->toIso8601String()];
        $url = "/api/v1/courses/{$this->course->id}/live-classes";

        $this->actingAs($this->course->instructor, 'sanctum')->postJson($url, $body)->assertConflict()->assertJson(['code' => 'instructor_busy']);

        $batchInstructor = User::factory()->instructor()->create();
        Batch::factory()->create(['course_id' => $this->course->id, 'instructor_id' => $batchInstructor->id]);
        $this->actingAs($batchInstructor, 'sanctum')->postJson($url, $body)
            ->assertUnprocessable()->assertJson(['code' => 'instructor_not_assigned']);
    }

    public function test_provider_secrets_and_room_ids_never_reach_the_api(): void
    {
        config(['lms.live.jitsi.app_id' => 'lms', 'lms.live.jitsi.app_secret' => 'top-secret']);
        $class = $this->liveClass(['provider' => 'jitsi', 'provider_room_id' => 'room-xyz'], live: true);
        $this->actingAs($this->student, 'sanctum');

        $this->getJson("/api/v1/live-classes/{$class->id}")->assertOk()->assertDontSee('room-xyz');
        $url = $this->postJson("/api/v1/live-classes/{$class->id}/join")->json('join_url');

        $this->assertStringStartsWith('https://meet.jit.si/room-xyz?jwt=', $url);
        $this->assertStringNotContainsString('top-secret', $url);
        $claims = json_decode(base64_decode(strtr(explode('.', $url)[count(explode('.', $url)) - 2], '-_', '+/')), true);
        $this->assertFalse($claims['context']['user']['moderator']);
        $this->assertSame('room-xyz', $claims['room']);
    }

    public function test_scheduler_closes_forgotten_classes(): void
    {
        $open = $this->liveClass(live: true);
        $neverStarted = $this->liveClass(['starts_at' => now()->addMinutes(5), 'ends_at' => now()->addMinutes(20)]);
        $this->travel(3)->hours();

        $this->artisan('live-classes:close-overdue')->assertSuccessful();

        $this->assertSame(LiveClassStatus::Completed, $open->refresh()->status);
        $this->assertSame(LiveClassStatus::Cancelled, $neverStarted->refresh()->status);
    }
}
