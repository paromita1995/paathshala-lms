<x-layout :title="$lesson->exists ? 'Edit lesson' : 'New lesson'">
    <div>
        <p class="crumb"><a href="{{ route('courses.show', $module->course) }}">{{ $module->course->title }}</a> / {{ $module->title }}</p>
        <h1>{{ $lesson->exists ? 'Edit lesson' : 'New lesson' }}</h1>
    </div>
    <form class="card pad stack form" method="post" enctype="multipart/form-data" action="{{ $lesson->exists ? route('lessons.update', $lesson) : route('lessons.store', $module) }}">
        @csrf @if ($lesson->exists) @method('put') @endif
        <x-field name="title" label="Title" :value="$lesson->title" required maxlength="150" />
        <div class="two">
            <x-field name="type" label="Type" :value="$lesson->type" :options="['text' => 'Text', 'video' => 'Video or external link', 'file' => 'File to download']" data-lesson-type />
            <x-field name="position" label="Position in module" type="number" min="1" :value="$lesson->position" hint="Empty puts it at the end" />
        </div>
        <div data-for-type="video"><x-field name="external_url" label="Link" type="url" :value="$lesson->external_url" placeholder="https://" /></div>
        <div data-for-type="file"><x-field name="file" label="File" type="file" :hint="$lesson->file_name ? 'Current file: '.$lesson->file_name.'. Choose another one to replace it.' : 'PDF, Office, text, image or ZIP, up to '.(config('lms.max_upload_kb') / 1024).' MB'" /></div>
        <x-field name="body" label="Text or notes" type="textarea" :value="$lesson->body" />
        <x-checkbox name="is_published" label="Published: enrolled students can open it, and it counts towards progress" :checked="$lesson->is_published" />
        <div class="end"><a class="btn" href="{{ route('courses.show', $module->course) }}">Cancel</a><button class="primary" data-busy="Saving…">Save lesson</button></div>
    </form>
</x-layout>
