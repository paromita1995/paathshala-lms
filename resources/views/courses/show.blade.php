@php($user = auth()->user())
<x-layout :title="$course->title">
    <div class="head">
        <div>
            <p class="crumb"><a href="{{ route('courses.index') }}">Courses</a></p>
            <h1>{{ $course->title }}</h1>
            <p class="sub">{{ $course->code }} · {{ $course->instructor?->name ?? 'No instructor' }}</p>
            @if ($course->description)<p class="sub">{{ $course->description }}</p>@endif
        </div>
        <div class="actions">
            @if ($user->isStudent())
                <x-progress :value="$course->progress" />
            @else
                <x-badge :value="$course->status" />
                @can('scheduleClass', $course)<a class="btn primary" href="{{ route('live.create', $course) }}">Schedule live class</a>@endcan
                @can('admin')<a class="btn" href="{{ route('courses.edit', $course) }}">Edit course</a>@endcan
            @endif
        </div>
    </div>

    <div class="cols">
        <div class="stack">
            @forelse ($course->modules as $module)
                <section class="card">
                    <header>
                        <h2>{{ $module->title }}</h2>
                        @can('manageContent', $course)<a class="btn small" href="{{ route('lessons.create', $module) }}">Add lesson</a>@endcan
                    </header>
                    @if ($module->lessons->isEmpty())
                        <x-empty title="No lessons yet">{{ $user->isStudent() ? 'Lessons appear here when they are published.' : '' }}</x-empty>
                    @else
                        <ul class="rows">
                            @foreach ($module->lessons as $lesson)
                                <li>
                                    <div class="main">
                                        <a href="{{ route('lessons.show', $lesson) }}">{{ $lesson->title }}</a>
                                        <div class="meta">{{ $lesson->type->label() }}</div>
                                    </div>
                                    <div class="end">
                                        @if ($user->isStudent())
                                            @if ($lesson->is_completed)<span class="badge good">Completed</span>@endif
                                        @else
                                            <span class="badge {{ $lesson->is_published ? 'good' : 'warn' }}">{{ $lesson->is_published ? 'Published' : 'Unpublished' }}</span>
                                            @can('manageContent', $course)
                                                <form method="post" action="{{ route('lessons.publish', $lesson) }}">@csrf @method('patch')<button class="small">{{ $lesson->is_published ? 'Unpublish' : 'Publish' }}</button></form>
                                                <a class="btn small" href="{{ route('lessons.edit', $lesson) }}" aria-label="Edit {{ $lesson->title }}">Edit</a>
                                            @endcan
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @empty
                <section class="card"><x-empty title="No modules yet">{{ $user->isStudent() ? 'The course content is being prepared.' : 'Add the first module to start building the course.' }}</x-empty></section>
            @endforelse

            @can('manageContent', $course)
                <form class="card pad inline" method="post" action="{{ route('modules.store', $course) }}">
                    @csrf
                    <input name="title" aria-label="Title of the new module" placeholder="Title of the new module" required maxlength="150">
                    <button data-busy="Adding…">Add module</button>
                </form>
            @endcan
        </div>

        <div class="stack">
            <section class="card">
                <header><h2>Upcoming classes</h2></header>
                @if ($classes->isEmpty())
                    <x-empty title="No upcoming classes"></x-empty>
                @else
                    <ul class="rows">@foreach ($classes as $class)<x-class-row :$class :show-course="false" />@endforeach</ul>
                @endif
            </section>

            @unless ($user->isStudent())
                <section class="card">
                    <header><h2>Batches</h2>@can('admin')<a class="btn small" href="{{ route('batches.create', $course) }}">Add batch</a>@endcan</header>
                    @if ($course->batches->isEmpty())
                        <x-empty title="No batches yet"></x-empty>
                    @else
                        <ul class="rows">
                            @foreach ($course->batches as $batch)
                                <li>
                                    <div class="main">
                                        <b>{{ $batch->name }}</b>
                                        <div class="meta">{{ $batch->instructor?->name ?? $course->instructor?->name ?? 'No instructor' }} · {{ $batch->active_enrolments_count }}{{ $batch->capacity ? " of {$batch->capacity}" : '' }} students</div>
                                    </div>
                                    @can('admin')<a class="btn small" href="{{ route('batches.edit', $batch) }}" aria-label="Edit {{ $batch->name }} batch">Edit</a>@endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endunless
        </div>
    </div>

    @if ($students)
        <section class="card" id="students">
            <header>
                <h2>Students</h2>
                <form class="inline" method="get" action="#students">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Name or email" aria-label="Search students">
                    <select name="batch_id" aria-label="Batch">
                        <option value="">All batches</option>
                        @foreach ($course->batches as $batch)<option value="{{ $batch->id }}" @selected(request('batch_id') == $batch->id)>{{ $batch->name }}</option>@endforeach
                    </select>
                    <button>Filter</button>
                    @can('admin')<a class="btn" href="{{ route('enrolments.create', ['course_id' => $course->id]) }}">Enrol student</a>@endcan
                </form>
            </header>
            @if ($students->isEmpty())
                <x-empty title="No students found">Enrolled students appear here with their progress and attendance.</x-empty>
            @else
                <div class="table"><table>
                    <thead><tr><th>Student</th><th>Batch</th><th>Progress</th><th>Attendance</th></tr></thead>
                    <tbody>
                        @foreach ($students as $enrolment)
                            <tr>
                                <td><b>{{ $enrolment->student->name }}</b><div class="meta">{{ $enrolment->student->email }}</div></td>
                                <td>@can('admin')<a href="{{ route('enrolments.show', $enrolment) }}">{{ $enrolment->batch?->name ?? 'No batch' }}</a>@else{{ $enrolment->batch?->name ?? 'No batch' }}@endcan</td>
                                <td><x-progress :value="$enrolment->progress" /></td>
                                <td><x-attendance-rate :value="$enrolment->attendance" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
                {{ $students->fragment('students')->links() }}
            @endif
        </section>
    @endif
</x-layout>
