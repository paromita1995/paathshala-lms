<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LessonRequest;
use App\Http\Requests\ModuleRequest;
use App\Http\Resources\LessonResource;
use App\Http\Resources\ModuleResource;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\LessonService;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentController extends Controller
{
    public function storeModule(ModuleRequest $request, Course $course): ModuleResource
    {
        return new ModuleResource($course->modules()->create([
            'title' => $request->validated('title'),
            'position' => $request->validated('position') ?? $course->modules()->max('position') + 1,
        ]));
    }

    public function storeLesson(LessonRequest $request, Module $module, LessonService $lessons): LessonResource
    {
        return new LessonResource($lessons->save($module, $request->validated()));
    }

    public function updateLesson(LessonRequest $request, Lesson $lesson, LessonService $lessons): LessonResource
    {
        return new LessonResource($lessons->save($lesson->module, $request->validated(), $lesson));
    }

    public function showLesson(Lesson $lesson): LessonResource
    {
        Gate::authorize('view', $lesson);

        return new LessonResource($lesson);
    }

    public function download(Lesson $lesson): StreamedResponse
    {
        Gate::authorize('view', $lesson);
        abort_unless($lesson->file_path && Storage::exists($lesson->file_path), 404);

        return Storage::download($lesson->file_path, $lesson->file_name);
    }

    public function complete(Request $request, Lesson $lesson, ProgressService $progress): JsonResponse
    {
        Gate::authorize('complete', $lesson);
        $progress->complete($request->user(), $lesson);

        return $this->progressOf($request, $lesson, $progress);
    }

    public function undo(Request $request, Lesson $lesson, ProgressService $progress): JsonResponse
    {
        Gate::authorize('complete', $lesson);
        $progress->undo($request->user(), $lesson);

        return $this->progressOf($request, $lesson, $progress);
    }

    private function progressOf(Request $request, Lesson $lesson, ProgressService $progress): JsonResponse
    {
        $courseId = $lesson->module->course_id;

        return response()->json(['progress' => $progress->forStudent($request->user()->id, [$courseId])[$courseId]->toArray()]);
    }
}
