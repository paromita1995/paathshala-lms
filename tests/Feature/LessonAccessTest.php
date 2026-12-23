<?php

namespace Tests\Feature;

use App\Enums\EnrolmentStatus;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LessonAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Lesson $ownLesson;

    private Lesson $otherLesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->create();
        $this->ownLesson = Lesson::factory()->create();
        $this->otherLesson = Lesson::factory()->create();
        Enrolment::factory()->create(['student_id' => $this->student->id, 'course_id' => $this->ownLesson->module->course_id]);
    }

    public function test_guests_are_sent_to_login_and_get_401_from_the_api(): void
    {
        $this->get("/lessons/{$this->ownLesson->id}")->assertRedirect('/login');
        $this->getJson("/api/v1/lessons/{$this->ownLesson->id}")->assertUnauthorized();
    }

    public function test_student_opens_a_lesson_of_their_course_but_not_of_another_course(): void
    {
        $this->actingAs($this->student);

        $this->get("/lessons/{$this->ownLesson->id}")->assertOk()->assertSee($this->ownLesson->title);
        $this->get("/lessons/{$this->otherLesson->id}")->assertNotFound();
        $this->get("/courses/{$this->otherLesson->module->course_id}")->assertNotFound();
        $this->put("/lessons/{$this->otherLesson->id}/completion")->assertNotFound();
    }

    public function test_api_answers_the_same_for_a_foreign_and_a_missing_lesson(): void
    {
        $this->actingAs($this->student, 'sanctum');

        $foreign = $this->getJson("/api/v1/lessons/{$this->otherLesson->id}")->assertNotFound();
        $missing = $this->getJson('/api/v1/lessons/999999')->assertNotFound();

        $this->assertSame($missing->getContent(), $foreign->getContent());
    }

    public function test_student_cannot_see_an_unpublished_lesson_anywhere(): void
    {
        $draft = Lesson::factory()->unpublished()->create(['module_id' => $this->ownLesson->module_id, 'title' => 'Secret draft']);
        $this->actingAs($this->student);

        $this->get("/lessons/{$draft->id}")->assertNotFound();
        $this->get("/courses/{$draft->module->course_id}")->assertOk()->assertDontSee('Secret draft');
        $this->actingAs($this->student, 'sanctum')
            ->getJson("/api/v1/courses/{$draft->module->course_id}")->assertOk()->assertDontSee('Secret draft');
    }

    public function test_access_ends_when_the_enrolment_is_paused_or_cancelled(): void
    {
        $this->actingAs($this->student);

        foreach ([EnrolmentStatus::Inactive, EnrolmentStatus::Cancelled] as $status) {
            Enrolment::where('student_id', $this->student->id)->update(['status' => $status]);
            $this->get("/lessons/{$this->ownLesson->id}")->assertNotFound();
        }
    }

    public function test_download_follows_the_same_rule(): void
    {
        Storage::fake('local');
        Storage::put('lessons/a.pdf', 'content');
        foreach ([$this->ownLesson, $this->otherLesson] as $lesson) {
            $lesson->update(['type' => 'file', 'file_path' => 'lessons/a.pdf', 'file_name' => 'Notes.pdf']);
        }
        $this->actingAs($this->student);

        $this->get("/lessons/{$this->ownLesson->id}/download")->assertOk()->assertDownload('Notes.pdf');
        $this->get("/lessons/{$this->otherLesson->id}/download")->assertNotFound();
    }

    public function test_only_the_lead_instructor_edits_content(): void
    {
        $course = $this->ownLesson->module->course;
        $stranger = User::factory()->instructor()->create();
        $payload = ['title' => 'New lesson', 'type' => 'text', 'body' => 'Hello', 'is_published' => true];
        $url = "/api/v1/modules/{$this->ownLesson->module_id}/lessons";

        $this->actingAs($this->student, 'sanctum')->postJson($url, $payload)->assertForbidden();
        $this->actingAs($stranger, 'sanctum')->postJson($url, $payload)->assertForbidden();
        $this->actingAs($course->instructor, 'sanctum')->postJson($url, $payload)->assertCreated();
    }

    public function test_script_links_are_rejected(): void
    {
        $module = Module::factory()->create();

        $this->actingAs($module->course->instructor, 'sanctum')
            ->postJson("/api/v1/modules/{$module->id}/lessons", ['title' => 'x', 'type' => 'video', 'external_url' => 'javascript:alert(1)'])
            ->assertUnprocessable()->assertJsonValidationErrors('external_url');
    }

    public function test_draft_course_is_hidden_from_enrolled_students(): void
    {
        Course::whereKey($this->ownLesson->module->course_id)->update(['status' => 'draft']);

        $this->actingAs($this->student)->get("/lessons/{$this->ownLesson->id}")->assertNotFound();
    }
}
