<x-layout title="Enrol student">
    <h1>Enrol student</h1>
    <form class="card pad stack form" method="get">
        <x-field name="course_id" label="Course" :value="$course?->id" :options="$courses" placeholder="Choose a course" required />
        <x-field name="q" label="Find student" type="search" :value="request('q')" placeholder="Name or email (optional)" />
        <div class="end"><button @class(['primary' => ! $course]) data-busy="Searching…">Find students</button></div>
    </form>
    @if ($course)
        @if ($students->isEmpty())
            <section class="card"><x-empty title="No students to enrol">Every matching student is already enrolled in this course.</x-empty></section>
        @else
            <form class="card pad stack form" method="post" action="{{ route('enrolments.store') }}">
                @csrf
                <input type="hidden" name="course_id" value="{{ $course->id }}">
                <x-field name="student_id" label="Student" :options="$students->mapWithKeys(fn ($s) => [$s->id => $s->name.' ('.$s->email.')'])" :hint="$students->count() === 50 ? 'Showing the first 50. Search to narrow the list.' : null" />
                <x-field name="batch_id" label="Batch" :options="$course->batches->pluck('name', 'id')" placeholder="No batch (course-wide classes only)" />
                <div class="end"><button class="primary" data-busy="Enrolling…">Enrol student</button></div>
            </form>
        @endif
    @endif
</x-layout>
