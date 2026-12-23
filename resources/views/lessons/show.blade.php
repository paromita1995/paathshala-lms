@php($user = auth()->user())
<x-layout :title="$lesson->title">
    <div class="head">
        <div>
            <p class="crumb"><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a> / {{ $lesson->module->title }}</p>
            <h1>{{ $lesson->title }}</h1>
            <p class="sub">{{ $lesson->type->label() }}@unless ($lesson->is_published) · Unpublished, students cannot see it @endunless</p>
        </div>
        @can('update', $lesson)<div class="actions"><a class="btn" href="{{ route('lessons.edit', $lesson) }}">Edit lesson</a></div>@endcan
    </div>
    <article class="card pad stack">
        @if ($lesson->type === App\Enums\LessonType::Video)
            <p><a class="btn primary" href="{{ $lesson->external_url }}" target="_blank" rel="noopener noreferrer">Open video or resource</a></p>
            <p class="meta">Opens {{ parse_url($lesson->external_url, PHP_URL_HOST) }} in a new tab.</p>
        @elseif ($lesson->type === App\Enums\LessonType::File)
            <p><a class="btn primary" href="{{ route('lessons.download', $lesson) }}">Download {{ $lesson->file_name }}</a></p>
        @endif
        @if ($lesson->body)<div class="prose">{{ $lesson->body }}</div>@endif
    </article>
    <div class="head">
        <div class="actions">
            @if ($previousId)<a class="btn" href="{{ route('lessons.show', $previousId) }}">Previous lesson</a>@endif
            @if ($nextId)<a class="btn" href="{{ route('lessons.show', $nextId) }}">Next lesson</a>@endif
        </div>
        @if ($user->isStudent())
            <form method="post" action="{{ route('lessons.complete', $lesson) }}">
                @csrf
                @if ($isCompleted)
                    @method('delete')<span class="badge good">Completed</span> <button class="small">Undo</button>
                @else
                    @method('put')<button class="primary" data-busy="Saving…">Mark as completed</button>
                @endif
            </form>
        @endif
    </div>
</x-layout>
