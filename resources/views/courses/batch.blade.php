<x-layout :title="$batch->exists ? 'Edit batch' : 'New batch'">
    <div>
        <p class="crumb"><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a></p>
        <h1>{{ $batch->exists ? 'Edit batch' : 'New batch' }}</h1>
    </div>
    <form class="card pad stack form" method="post" action="{{ $batch->exists ? route('batches.update', $batch) : route('batches.store', $course) }}">
        @csrf @if ($batch->exists) @method('put') @endif
        <x-field name="name" label="Name" :value="$batch->name" required maxlength="100" />
        <x-field name="instructor_id" label="Batch instructor" :value="$batch->instructor_id" :options="$instructors" placeholder="Same as the course lead" hint="Sees only this batch of the course" />
        <div class="two">
            <x-field name="starts_on" label="Start date" type="date" :value="$batch->starts_on?->toDateString()" />
            <x-field name="ends_on" label="End date" type="date" :value="$batch->ends_on?->toDateString()" />
        </div>
        <x-field name="capacity" label="Capacity" type="number" min="1" :value="$batch->capacity" hint="Leave empty for no limit" />
        <div class="end"><a class="btn" href="{{ route('courses.show', $course) }}">Cancel</a><button class="primary" data-busy="Saving…">Save batch</button></div>
    </form>
</x-layout>
