@props(['class', 'showCourse' => true])
<li>
    <div class="main">
        <a href="{{ route('live.show', $class) }}">{{ $class->title }}</a>
        <div class="meta">@time($class->starts_at)</div>
        <div class="meta">{{ collect([$showCourse ? $class->course->title : null, $class->batch?->name ? $class->batch->name.' batch' : 'All batches', $class->instructor->name])->filter()->join(' · ') }}</div>
    </div>
    <div class="end"><x-badge :value="$class->status" /></div>
</li>
