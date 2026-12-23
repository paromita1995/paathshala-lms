<?php

namespace Tests\Feature;

use App\Live\Providers\MockProvider;
use App\Models\Attendance;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\LiveClassService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AttendanceWebhookTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private LiveClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->student = User::factory()->create();
        $this->class = LiveClass::factory()->live()->create(); // one hour, started now
        Enrolment::factory()->create(['student_id' => $this->student->id, 'course_id' => $this->class->course_id]);
    }

    private function send(string $type, int $minute, string $connection = 'c1', ?string $eventId = null, ?int $userId = null, array $headers = []): TestResponse
    {
        $webhook = app(MockProvider::class)->buildWebhook(
            $this->class->provider_room_id, $userId ?? $this->student->id, "participant.$type", $connection, $this->class->starts_at->addMinutes($minute), $eventId,
        );

        return $this->call('POST', '/api/v1/webhooks/live/mock', content: $webhook['body'], server: $this->transformHeadersToServerVars([
            ...$webhook['headers'], 'Content-Type' => 'application/json', 'Accept' => 'application/json', ...$headers,
        ]));
    }

    private function finish(int $minute = 60): Attendance
    {
        $this->travelTo($this->class->starts_at->addMinutes($minute));
        app(LiveClassService::class)->complete($this->class, null);

        return Attendance::where('student_id', $this->student->id)->sole();
    }

    public function test_late_join_disconnect_and_rejoin_give_one_row_without_the_gap(): void
    {
        $this->send('joined', 15, 'c1')->assertAccepted();
        $this->send('left', 25, 'c1');
        $this->send('joined', 30, 'c2');
        $this->send('left', 60, 'c2');

        $attendance = $this->finish();

        $this->assertSame(40 * 60, $attendance->duration_seconds); // 10 + 30, not 45
        $this->assertSame(2, $attendance->join_count);
        $this->assertTrue($attendance->is_late);
        $this->assertFalse($attendance->is_estimated);
        $this->assertSame('present', $attendance->status->value); // 40 of 60 minutes
    }

    public function test_redelivered_webhook_changes_nothing(): void
    {
        $this->send('joined', 0, eventId: 'evt-1')->assertJson(['stored' => 1]);
        $this->send('joined', 0, eventId: 'evt-1')->assertAccepted()->assertJson(['stored' => 0, 'duplicate' => 1]);

        $this->assertDatabaseCount('attendance_events', 1);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_events_may_arrive_in_the_wrong_order_and_after_the_class(): void
    {
        $this->send('left', 50);
        $this->finish();
        $this->send('joined', 5)->assertAccepted();

        $this->assertSame(45 * 60, Attendance::sole()->duration_seconds);
    }

    public function test_missing_leave_event_is_closed_at_the_end_and_flagged(): void
    {
        $this->send('joined', 20);

        $attendance = $this->finish();

        $this->assertSame(40 * 60, $attendance->duration_seconds);
        $this->assertTrue($attendance->is_estimated);
    }

    public function test_opening_the_link_only_is_unverified_and_no_show_is_absent(): void
    {
        $noShow = User::factory()->create();
        Enrolment::factory()->create(['student_id' => $noShow->id, 'course_id' => $this->class->course_id]);
        app(LiveClassService::class)->join($this->class, $this->student, asHost: false);

        $this->assertSame('unverified', $this->finish()->status->value);
        $this->assertDatabaseHas('attendances', ['student_id' => $noShow->id, 'status' => 'absent']);
    }

    public function test_unsigned_stale_and_tampered_webhooks_are_refused(): void
    {
        $this->send('joined', 0, headers: ['x-mock-signature' => 'wrong'])->assertUnauthorized();
        $this->send('joined', 0, headers: ['x-mock-timestamp' => (string) now()->subHour()->timestamp])->assertUnauthorized();
        $this->postJson('/api/v1/webhooks/live/jitsi', [])->assertUnauthorized();
        $this->postJson('/api/v1/webhooks/live/unknown', [])->assertNotFound();

        $this->assertDatabaseCount('attendance_events', 0);
    }

    public function test_events_for_people_outside_the_class_are_ignored(): void
    {
        $this->send('joined', 0, userId: User::factory()->create()->id)->assertJson(['ignored' => 1]);
        $this->send('joined', 0, userId: $this->class->instructor_id)->assertJson(['ignored' => 1]);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_database_blocks_a_second_attendance_row(): void
    {
        $row = ['live_class_id' => $this->class->id, 'student_id' => $this->student->id, 'status' => 'absent'];
        Attendance::create($row);

        $this->expectException(UniqueConstraintViolationException::class);
        Attendance::create($row);
    }

    public function test_correction_needs_a_reason_keeps_the_measured_value_and_is_staff_only(): void
    {
        $attendance = $this->finish();
        $url = "/api/v1/attendances/{$attendance->id}/override";

        $this->actingAs($this->student, 'sanctum')->putJson($url, ['status' => 'present', 'note' => 'please'])->assertForbidden();
        $this->actingAs($this->class->instructor, 'sanctum');
        $this->putJson($url, ['status' => 'present'])->assertUnprocessable();
        $this->putJson($url, ['status' => 'present', 'note' => 'Joined by phone'])->assertOk()
            ->assertJsonPath('data.status', 'present')->assertJsonPath('data.measured_status', 'absent');
    }

    public function test_mock_room_reports_through_the_signed_webhook_path(): void
    {
        $url = app(LiveClassService::class)->join($this->class, $this->student, asHost: false);
        $this->get($url)->assertOk()->assertSee('Mock');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->postJson('/mock-room/event', ['ticket' => $query['ticket'], 'type' => 'participant.joined', 'connection_id' => fake()->uuid()])
            ->assertOk()->assertJson(['stored' => 1]);
        $this->get('/mock-room?ticket=forged')->assertForbidden();

        $this->finish();
        $this->postJson('/mock-room/event', ['ticket' => $query['ticket'], 'type' => 'participant.joined', 'connection_id' => fake()->uuid()])
            ->assertConflict();
    }
}
