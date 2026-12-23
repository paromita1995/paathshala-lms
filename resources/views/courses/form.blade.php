<x-layout :title="$course->exists ? 'Edit course' : 'New course'">
    <h1>{{ $course->exists ? 'Edit course' : 'New course' }}</h1>
    <form class="card pad stack form" method="post" action="{{ $course->exists ? route('courses.update', $course) : route('courses.store') }}">
        @csrf @if ($course->exists) @method('put') @endif
        <div class="two">
            <x-field name="code" label="Code" :value="$course->code" required maxlength="30" hint="Letters, numbers and dashes, for example WEB-101" />
            <x-field name="status" label="Status" :value="$course->status" :options="['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived']" hint="Students see active courses only" />
        </div>
        <x-field name="title" label="Title" :value="$course->title" required maxlength="150" />
        <x-field name="description" label="Description" type="textarea" :value="$course->description" />
        <x-field name="instructor_id" label="Lead instructor" :value="$course->instructor_id" :options="$instructors" placeholder="Not assigned" hint="Manages the content and every batch of this course" />
        <div class="end"><a class="btn" href="{{ $course->exists ? route('courses.show', $course) : route('courses.index') }}">Cancel</a><button class="primary" data-busy="Saving…">Save course</button></div>
    </form>
</x-layout>
