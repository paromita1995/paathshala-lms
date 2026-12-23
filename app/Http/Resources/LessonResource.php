<?php

namespace App\Http\Resources;

use App\Enums\LessonType;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lesson */
class LessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $single = $request->routeIs('api.lessons.*', 'api.modules.lessons.*');

        return [
            'id' => $this->id,
            'module_id' => $this->module_id,
            'title' => $this->title,
            'type' => $this->type,
            'position' => $this->position,
            'is_published' => $this->is_published,
            'is_completed' => $this->when($this->hasAttribute('is_completed'), fn () => (bool) $this->is_completed),
            // The content is left out of course outlines to keep them small.
            $this->mergeWhen($single, fn () => [
                'body' => $this->body,
                'external_url' => $this->external_url,
                'file_name' => $this->file_name,
                'download_url' => $this->type === LessonType::File ? route('api.lessons.download', $this->id) : null,
            ]),
        ];
    }
}
