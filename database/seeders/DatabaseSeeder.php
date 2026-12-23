<?php

namespace Database\Seeders;

use App\Enums\EnrolmentStatus;
use App\Enums\LessonType;
use App\Enums\Role;
use App\Live\Providers\MockProvider;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\EnrolmentService;
use App\Services\LiveClassService;
use App\Services\ProgressService;
use App\Services\WebhookIngestor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo data (fictional people). It goes through the real services, at simulated past times, so
 * transitions, rosters, webhooks and attendance are produced by the same code the app uses.
 * Class times are relative to the moment of seeding: seed again shortly before a demo.
 */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'Password123';

    public function __construct(
        private readonly EnrolmentService $enrolments,
        private readonly LiveClassService $liveClasses,
        private readonly ProgressService $progress,
        private readonly WebhookIngestor $webhooks,
        private readonly MockProvider $mock,
    ) {}

    public function run(): void
    {
        $now = CarbonImmutable::now()->startOfMinute();

        $admin = $this->user('Asha Admin', 'admin@lms.test', Role::Admin);
        $riya = $this->user('Riya Sen', 'riya@lms.test', Role::Instructor);
        $arjun = $this->user('Arjun Rao', 'arjun@lms.test', Role::Instructor);
        $ananya = $this->user('Ananya Das', 'ananya@lms.test');
        $rahul = $this->user('Rahul Iyer', 'rahul@lms.test');
        $meera = $this->user('Meera Nair', 'meera@lms.test');
        $sourav = $this->user('Sourav Pal', 'sourav@lms.test');
        $kabir = $this->user('Kabir Khan', 'kabir@lms.test');
        $others = collect(range(1, 14))->map(fn (int $i) => $this->user("Demo Student $i", "student$i@lms.test"));

        $web = Course::create(['code' => 'WEB-101', 'title' => 'Web Development with Laravel', 'status' => 'active', 'instructor_id' => $riya->id,
            'description' => 'From HTTP basics to a tested Laravel application.']);
        $db = Course::create(['code' => 'DB-201', 'title' => 'Relational Database Design', 'status' => 'active', 'instructor_id' => $arjun->id,
            'description' => 'Modelling, constraints, indexes and transactions.']);
        $new = Course::create(['code' => 'API-301', 'title' => 'API Design', 'status' => 'active', 'instructor_id' => $riya->id,
            'description' => 'Content is being prepared. No lesson is published yet.']);
        Course::create(['code' => 'OPS-401', 'title' => 'Deployment and Operations', 'status' => 'draft', 'instructor_id' => $arjun->id]);

        $webLessons = $this->content($web, [
            'Foundations' => ['How the web works', 'Routing and controllers', 'Blade templates', 'Forms and validation'],
            'Working with data' => ['Migrations', 'Eloquent models', 'Relationships', 'Query performance'],
            'Shipping' => ['Authentication', 'Authorization', 'Testing', 'Deployment checklist'],
        ], unpublished: ['Testing', 'Deployment checklist']);
        $dbLessons = $this->content($db, ['Modelling' => ['Entities and keys', 'Normal forms'], 'Integrity' => ['Constraints', 'Transactions']]);
        $this->content($new, ['Outline' => ['REST principles', 'Versioning']], unpublished: ['REST principles', 'Versioning']);

        $morning = $web->batches()->create(['name' => 'Morning', 'capacity' => 30, 'starts_on' => $now->subDays(20)]);
        // Arjun teaches one batch of Riya's course, so he sees that batch and not Morning.
        $evening = $web->batches()->create(['name' => 'Evening', 'capacity' => 30, 'instructor_id' => $arjun->id, 'starts_on' => $now->subDays(20)]);
        $weekend = $db->batches()->create(['name' => 'Weekend', 'capacity' => 10, 'starts_on' => $now->subDays(15)]);

        $this->at($now->subDays(20), function () use ($admin, $web, $db, $new, $morning, $evening, $weekend, $ananya, $rahul, $meera, $sourav, $kabir, $others) {
            foreach ([$ananya, $rahul, $meera, $kabir, ...$others->take(7)] as $student) {
                $this->enrolments->enrol($student, $web, $morning, $admin);
            }
            foreach ($others->slice(7) as $student) {
                $this->enrolments->enrol($student, $web, $evening, $admin);
            }
            foreach ([$sourav, $rahul, ...$others->take(3)] as $student) {
                $this->enrolments->enrol($student, $db, $weekend, $admin);
            }
            $this->enrolments->enrol($ananya, $new, null, $admin);
        });

        // Ananya: 5 of 10 published lessons = 50%, although the course has 12 lessons.
        $webLessons->take(5)->each(fn (Lesson $lesson) => $this->progress->complete($ananya, $lesson));
        $webLessons->take(8)->each(fn (Lesson $lesson) => $this->progress->complete($rahul, $lesson));
        $webLessons->take(3)->each(fn (Lesson $lesson) => $this->progress->complete($meera, $lesson));
        $dbLessons->each(fn (Lesson $lesson) => $this->progress->complete($sourav, $lesson));

        // Held five days ago. Rahul was late and reconnected; Kabir only opened the link; others were absent.
        $start = $now->subDays(5)->setTime(4, 30);
        $first = $this->schedule($web, $morning, $riya, 'Routing deep dive', $start, 60);
        $this->at($start, fn () => $this->liveClasses->start($first, $riya));
        $this->at($start->addMinutes(2), fn () => $this->liveClasses->join($first, $kabir, asHost: false));
        $this->attend($first, $ananya, [[0, 60]]);
        $this->attend($first, $meera, [[1, 58]]);
        $this->attend($first, $rahul, [[18, 30], [35, 60]]);
        $this->attend($first, $others[0], [[3, 25]]);
        $this->attend($first, $others[1], [[2, null]]); // the provider never reported the leave
        $this->at($start->addMinutes(60), fn () => $this->liveClasses->complete($first, $riya));
        $this->liveClasses->attachRecording($first->refresh(), 'https://example.com/recordings/routing-deep-dive');

        // Moved to Evening after attending that class: the attendance must stay in her history.
        $this->at($now->subDays(3), function () use ($meera, $evening, $kabir, $admin) {
            $this->enrolments->transfer(Enrolment::firstWhere('student_id', $meera->id), $evening, 'Timetable clash', $admin);
            $this->enrolments->changeStatus(Enrolment::firstWhere('student_id', $kabir->id), EnrolmentStatus::Inactive, 'On leave', $admin);
        });

        $start = $now->subDays(2)->setTime(13, 0);
        $constraints = $this->schedule($db, $weekend, $arjun, 'Constraints that protect data', $start, 90);
        $this->at($start, fn () => $this->liveClasses->start($constraints, $arjun));
        $this->attend($constraints, $sourav, [[0, 90]]);
        $this->attend($constraints, $rahul, [[5, 80]]);
        $this->at($start->addMinutes(90), fn () => $this->liveClasses->complete($constraints, $arjun));

        $start = $now->subDay()->setTime(4, 30);
        $cancelled = $this->schedule($web, $morning, $riya, 'Blade components', $start, 60);
        $this->at($start->subMinutes(20), fn () => $this->liveClasses->cancel($cancelled, $riya, 'Power cut at the studio. A new date will follow.'));

        // Live now, startable now, and later.
        $live = $this->schedule($web, $morning, $riya, 'Eloquent relationships', $now->subMinutes(5), 90);
        $this->at($now->subMinutes(5), fn () => $this->liveClasses->start($live, $riya));
        $this->schedule($db, $weekend, $arjun, 'Transactions clinic (Jitsi)', $now->addMinutes(10), 60, 'jitsi');
        $this->schedule($web, $morning, $riya, 'Doubt-clearing session', $now->addHours(3), 45);
        $this->schedule($web, $evening, $arjun, 'Evening batch: validation', $now->addDay(), 60);
        $this->schedule($web, null, $riya, 'Course-wide Q&A', $now->addDays(2), 60);
    }

    private function user(string $name, string $email, Role $role = Role::Student): User
    {
        return User::create(['name' => $name, 'email' => $email, 'role' => $role, 'password' => self::PASSWORD]);
    }

    /**
     * @param  array<string, list<string>>  $outline
     * @param  list<string>  $unpublished
     */
    private function content(Course $course, array $outline, array $unpublished = [])
    {
        $types = [LessonType::Text, LessonType::Video, LessonType::File];
        $number = 0;

        return collect($outline)->flatMap(function (array $titles, string $moduleTitle) use ($course, $unpublished, $types, &$number) {
            $module = $course->modules()->create(['title' => $moduleTitle, 'position' => $course->modules()->count() + 1]);

            return collect($titles)->map(function (string $title, int $index) use ($course, $module, $unpublished, $types, &$number) {
                $type = $types[$number++ % 3];
                $path = null;
                if ($type === LessonType::File) {
                    $path = "lessons/{$course->id}/".Str::random(20).'.txt';
                    Storage::put($path, "$title\n\nDemo handout for {$course->title}.\n");
                }

                return $module->lessons()->create([
                    'title' => $title,
                    'type' => $type,
                    'body' => "Demo notes for \"$title\".\n\nRead the key ideas, try them in the sample project, then mark the lesson as completed.",
                    'external_url' => $type === LessonType::Video ? 'https://example.com/videos/'.Str::slug($title) : null,
                    'file_path' => $path,
                    'file_name' => $path ? Str::slug($title).'.txt' : null,
                    'position' => $index + 1,
                    'is_published' => ! in_array($title, $unpublished, true),
                ]);
            });
        })->values();
    }

    private function schedule(Course $course, ?Batch $batch, User $instructor, string $title, CarbonImmutable $start, int $minutes, string $provider = 'mock'): LiveClass
    {
        return $this->at($start->subDays(7), fn () => $this->liveClasses->schedule($course, [
            'title' => $title, 'batch_id' => $batch?->id, 'instructor_id' => $instructor->id, 'provider' => $provider,
            'starts_at' => $start, 'ends_at' => $start->addMinutes($minutes),
        ], $instructor));
    }

    /** @param list<array{int, int|null}> $visits minutes after the start; null = no leave event */
    private function attend(LiveClass $liveClass, User $student, array $visits): void
    {
        foreach ($visits as [$from, $to]) {
            $connection = (string) Str::uuid();
            foreach (['participant.joined' => $from, 'participant.left' => $to] as $type => $minute) {
                if ($minute === null) {
                    continue;
                }
                $time = $liveClass->starts_at->addMinutes($minute);
                $this->at($time, function () use ($liveClass, $student, $type, $connection, $time) {
                    $webhook = $this->mock->buildWebhook($liveClass->provider_room_id, $student->id, $type, $connection, $time);
                    $this->webhooks->ingest('mock', $webhook['body'], $webhook['headers']);
                });
            }
        }
    }

    private function at(CarbonImmutable $time, callable $callback): mixed
    {
        CarbonImmutable::setTestNow($time);
        try {
            return $callback();
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
