<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    private Module $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->create();
        $this->course = Course::factory()->create();
        $this->module = Module::factory()->create(['course_id' => $this->course->id]);
        Enrolment::factory()->create(['student_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    private function percent(): ?int
    {
        return app(ProgressService::class)->forStudent($this->student->id, [$this->course->id])[$this->course->id]->percent;
    }

    public function test_twelve_lessons_two_unpublished_five_completed_is_fifty_percent(): void
    {
        $published = Lesson::factory(10)->create(['module_id' => $this->module->id]);
        Lesson::factory(2)->unpublished()->create(['module_id' => $this->module->id]);
        $this->actingAs($this->student, 'sanctum');

        foreach ($published->take(5) as $lesson) {
            $this->putJson("/api/v1/lessons/{$lesson->id}/completion")->assertOk();
        }

        $this->getJson('/api/v1/my/progress')
            ->assertJsonPath('data.0.progress', ['completed_lessons' => 5, 'published_lessons' => 10, 'percent' => 50]);
    }

    public function test_completed_lesson_that_is_unpublished_leaves_both_sides_of_the_fraction(): void
    {
        $lessons = Lesson::factory(4)->create(['module_id' => $this->module->id]);
        $service = app(ProgressService::class);
        $lessons->take(2)->each(fn ($lesson) => $service->complete($this->student, $lesson));
        $this->assertSame(50, $this->percent());

        $lessons[0]->update(['is_published' => false]);
        $this->assertSame(33, $this->percent()); // 1 of 3

        $lessons[0]->update(['is_published' => true]);
        $this->assertSame(50, $this->percent()); // the completion was kept
    }

    public function test_course_without_published_lessons_has_no_percentage(): void
    {
        $this->assertNull($this->percent());
        Lesson::factory()->unpublished()->create(['module_id' => $this->module->id]);
        $this->assertNull($this->percent());

        $this->actingAs($this->student)->get('/')->assertOk()->assertSee('No published lessons yet');
    }

    public function test_completing_twice_counts_once_and_can_be_undone(): void
    {
        $lesson = Lesson::factory()->create(['module_id' => $this->module->id]);
        $this->actingAs($this->student, 'sanctum');

        $this->putJson("/api/v1/lessons/{$lesson->id}/completion")->assertJsonPath('progress.percent', 100);
        $this->putJson("/api/v1/lessons/{$lesson->id}/completion")->assertJsonPath('progress.percent', 100);
        $this->assertDatabaseCount('lesson_completions', 1);
        $this->deleteJson("/api/v1/lessons/{$lesson->id}/completion")->assertJsonPath('progress.percent', 0);
    }

    public function test_staff_cannot_complete_lessons(): void
    {
        $lesson = Lesson::factory()->create(['module_id' => $this->module->id]);

        $this->actingAs($this->course->instructor, 'sanctum')
            ->putJson("/api/v1/lessons/{$lesson->id}/completion")->assertForbidden();
    }
}
