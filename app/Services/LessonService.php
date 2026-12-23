<?php

namespace App\Services;

use App\Enums\LessonType;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LessonService
{
    /** @param array<string, mixed> $data validated input, may contain an UploadedFile under "file" */
    public function save(Module $module, array $data, ?Lesson $lesson = null): Lesson
    {
        $lesson ??= new Lesson(['module_id' => $module->id]);
        $oldPath = $lesson->file_path;
        $file = $data['file'] ?? null;
        unset($data['file']);

        $lesson->fill($data);
        $lesson->position = $data['position'] ?? $lesson->position ?? ($module->lessons()->max('position') + 1);

        if ($file instanceof UploadedFile) {
            // The stored name is random; the original name is only used for the download header.
            $lesson->file_path = $file->store("lessons/{$module->course_id}");
            $lesson->file_name = $file->getClientOriginalName();
        }
        if ($lesson->type !== LessonType::File) {
            $lesson->file_path = $lesson->file_name = null;
        }
        if ($lesson->type !== LessonType::Video) {
            $lesson->external_url = null;
        }
        $lesson->save();

        if ($oldPath && $oldPath !== $lesson->file_path) {
            Storage::delete($oldPath);
        }

        return $lesson;
    }
}
