@php($user = auth()->user())
<x-layout title="Courses">
    <div class="head">
        <h1>Courses</h1>
        @can('admin')<div class="actions"><a class="btn primary" href="{{ route('courses.create') }}">New course</a></div>@endcan
    </div>
    <form class="filters" method="get">
        <x-field name="q" label="Search" type="search" :value="request('q')" placeholder="Title or code" />
        @unless ($user->isStudent())
            <x-field name="status" label="Status" :value="request('status')" :options="['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived']" placeholder="Any status" />
        @endunless
        <button>Filter</button>
        @if (request()->hasAny('q', 'status'))<a class="btn" href="{{ route('courses.index') }}">Clear</a>@endif
    </form>
    <section class="card">
        @if ($courses->isEmpty())
            <x-empty title="No courses found">{{ request()->hasAny('q', 'status') ? 'Try another search.' : 'Courses that you can access appear here.' }}</x-empty>
        @else
            <ul class="rows">
                @foreach ($courses as $course)
                    <li>
                        <div class="main">
                            <a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a>
                            <div class="meta">{{ $course->code }} · {{ $course->instructor?->name ?? 'No instructor' }}</div>
                        </div>
                        <div class="end">
                            @if ($user->isStudent())
                                <x-progress :value="$progress[$course->id]" />
                            @else
                                @if ($user->isAdmin())<span class="meta num">{{ $course->students_count }} {{ Str::plural('student', $course->students_count) }}</span>@endif
                                <x-badge :value="$course->status" />
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        {{ $courses->links() }}
    </section>
</x-layout>
