@php($user = auth()->user())
<x-layout :title="$class->exists ? 'Edit live class' : 'Schedule live class'">
    <div>
        <p class="crumb"><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a></p>
        <h1>{{ $class->exists ? 'Edit live class' : 'Schedule live class' }}</h1>
    </div>
    <form class="card pad stack form" method="post" action="{{ $class->exists ? route('live.update', $class) : route('live.store', $course) }}">
        @csrf @if ($class->exists) @method('put') @endif
        <x-field name="title" label="Title" :value="$class->title" required maxlength="150" />
        <x-field name="description" label="Description" type="textarea" :value="$class->description" />
        <div class="two">
            <x-field name="batch_id" label="For" :value="$class->batch_id" :options="$batches" :placeholder="$wholeCourse ? 'All batches of the course' : null" />
            <x-field name="instructor_id" label="Instructor" :value="$class->instructor_id ?? $course->instructor_id" :options="$instructors" />
            <x-field name="starts_at" label="Starts" type="datetime-local" :value="App\Support\Time::forInput($class->starts_at)" required :hint="'Your time zone: '.$user->timezone" />
            <x-field name="ends_at" label="Ends" type="datetime-local" :value="App\Support\Time::forInput($class->ends_at)" required />
        </div>
        @unless ($class->exists)
            <x-field name="provider" label="Provider" :value="$class->provider" :options="$providers" hint="Cannot be changed later" />
        @endunless
        <div class="end"><a class="btn" href="{{ $class->exists ? route('live.show', $class) : route('courses.show', $course) }}">Cancel</a><button class="primary" data-busy="Saving…">{{ $class->exists ? 'Save changes' : 'Schedule class' }}</button></div>
    </form>
</x-layout>
