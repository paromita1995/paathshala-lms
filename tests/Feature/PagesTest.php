<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Opens every page for every role on the demo data. Strict models turn an N+1 query into a failure. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'admin' => ['admin@lms.test', ['/', '/courses', '/courses?q=web&status=active', '/courses?q=zzz', '/courses/create', '/courses/{web}', '/courses/{web}/edit',
                '/courses/{web}/batches/create', '/batches/{batch}/edit', '/modules/{module}/lessons/create', '/lessons/{lesson}', '/lessons/{lesson}/edit',
                '/enrolments', '/enrolments?q=ananya', '/enrolments/create', '/enrolments/create?course_id={web}', '/enrolments/{enrolment}',
                '/live-classes', '/live-classes?when=past', '/live-classes/{past}', '/live-classes/{past}/attendance', '/live-classes/{live}', '/live-classes/{scheduled}/edit',
                '/courses/{web}/live-classes/create', '/users', '/users?role=student', '/users/create', '/users/{student}/edit']],
            'lead instructor' => ['riya@lms.test', ['/', '/courses', '/courses/{web}', '/lessons/{lesson}/edit', '/live-classes', '/live-classes/{past}', '/live-classes/{past}/attendance', '/courses/{web}/live-classes/create']],
            'batch instructor' => ['arjun@lms.test', ['/', '/courses/{web}', '/lessons/{lesson}', '/courses/{web}/live-classes/create']],
            'student' => ['ananya@lms.test', ['/', '/courses', '/courses/{web}', '/lessons/{lesson}', '/live-classes', '/live-classes?when=past', '/live-classes/{past}', '/live-classes/{live}', '/my-progress']],
        ];
    }

    #[DataProvider('pages')]
    public function test_pages_open(string $email, array $paths): void
    {
        Storage::fake('local');
        $this->seed();
        $web = Course::firstWhere('code', 'WEB-101');
        $ids = [
            '{web}' => $web->id,
            '{batch}' => $web->batches()->value('id'),
            '{module}' => $web->modules()->value('id'),
            '{lesson}' => Lesson::whereRelation('module', 'course_id', $web->id)->value('id'),
            '{enrolment}' => Enrolment::has('changes', '>', 1)->value('id'),
            '{past}' => LiveClass::firstWhere('title', 'Routing deep dive')->id,
            '{live}' => LiveClass::firstWhere('status', 'live')->id,
            '{scheduled}' => LiveClass::firstWhere('title', 'Course-wide Q&A')->id,
            '{student}' => User::firstWhere('email', 'ananya@lms.test')->id,
        ];
        $this->actingAs(User::firstWhere('email', $email));

        foreach ($paths as $path) {
            $response = $this->get(strtr($path, $ids));
            $this->assertSame(200, $response->status(), "$email $path: ".($response->exception?->getMessage() ?? ''));
        }
    }

    public function test_batch_instructor_does_not_get_the_other_batchs_class(): void
    {
        Storage::fake('local');
        $this->seed();

        $this->actingAs(User::firstWhere('email', 'arjun@lms.test'))
            ->get('/live-classes/'.LiveClass::firstWhere('title', 'Routing deep dive')->id.'/attendance')->assertNotFound();
    }

    public function test_student_report_uses_the_same_number_of_queries_for_any_class_size(): void
    {
        $course = Course::factory()->create();
        $batch = Batch::factory()->create(['course_id' => $course->id]);
        Lesson::factory()->create(['module_id' => $course->modules()->create(['title' => 'M', 'position' => 1])->id]);
        $class = LiveClass::factory()->create(['course_id' => $course->id, 'status' => 'completed']);
        $this->actingAs($course->instructor, 'sanctum');

        $count = function (int $students) use ($course, $batch, $class): int {
            Enrolment::factory($students)->create(['course_id' => $course->id, 'batch_id' => $batch->id])
                ->each(fn ($e) => Attendance::create(['live_class_id' => $class->id, 'student_id' => $e->student_id, 'status' => 'present']));
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson("/api/v1/courses/{$course->id}/students")->assertOk();

            return count(DB::getQueryLog());
        };

        $this->assertSame($count(1), $count(12));
    }
}
