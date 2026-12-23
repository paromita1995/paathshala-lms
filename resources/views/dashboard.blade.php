@php($user = auth()->user())
<x-layout title="Dashboard">
    <div class="head">
        <div>
            <h1>Hello, {{ $user->name }}</h1>
            <p class="sub">Times are shown in {{ $user->timezone }}.</p>
        </div>
    </div>

    <div class="stats">
        @foreach ($counts as $key => $count)
            <div @class(['stat', 'is-live' => $key === 'live_now' && $count > 0])><b>{{ $count }}</b><span>{{ ucfirst(str_replace('_', ' ', $key)) }}</span></div>
        @endforeach
    </div>

    <div class="cols">
        <section class="card">
            <header><h2>{{ $user->isStudent() ? 'My courses' : 'Active courses' }}</h2><a href="{{ route('courses.index') }}">All courses</a></header>
            @if ($courses->isEmpty())
                <x-empty title="No active courses">{{ $user->isStudent() ? 'An administrator adds you to a course.' : 'Courses appear here when they are active and assigned to you.' }}</x-empty>
            @else
                <ul class="rows">
                    @foreach ($courses as $course)
                        <li>
                            <div class="main">
                                <a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a>
                                <div class="meta">{{ $course->code }} · {{ $course->instructor?->name ?? 'No instructor' }}</div>
                                @if ($user->isStudent())<div class="meta">Attendance: <x-attendance-rate :value="$course->attendance" /></div>@endif
                            </div>
                            @if ($user->isStudent())
                                <x-progress :value="$course->progress" />
                            @else
                                <span class="meta num">{{ $course->students_count }} {{ Str::plural('student', $course->students_count) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <header><h2>Next live classes</h2><a href="{{ route('live.index') }}">All classes</a></header>
            @if ($upcoming->isEmpty())
                <x-empty title="No upcoming classes">Scheduled classes appear here.</x-empty>
            @else
                <ul class="rows">@foreach ($upcoming as $class)<x-class-row :$class />@endforeach</ul>
            @endif
        </section>
    </div>
</x-layout>
