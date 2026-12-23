<?php

namespace App\Http\Controllers\Web;

use App\Enums\LessonType;
use App\Http\Controllers\Controller;
use App\Http\Requests\LessonRequest;
use App\Http\Requests\ModuleRequest;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Module;
use App\Services\LessonService;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentController extends Controller
{
    public function storeModule(ModuleRequest $request, Course $course): RedirectResponse
    {
        $course->modules()->create([
            'title' => $request->validated('title'),
            'position' => $request->validated('position') ?? $course->modules()->max('position') + 1,
        ]);

        return back()->with('success', 'Module added.');
    }

    public function createLesson(Module $module): View
    {
        Gate::authorize('manageContent', $module->course);

        return view('lessons.form', ['module' => $module, 'lesson' => new Lesson(['type' => LessonType::Text, 'is_published' => false])]);
    }

    public function storeLesson(LessonRequest $request, Module $module, LessonService $lessons): RedirectResponse
    {
        $lessons->save($module, $request->validated());

        return redirect()->route('courses.show', $module->course_id)->with('success', 'Lesson added.');
    }

    public function editLesson(Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);
        Gate::authorize('update', $lesson);

        return view('lessons.form', ['module' => $lesson->module, 'lesson' => $lesson]);
    }

    public function updateLesson(LessonRequest $request, Lesson $lesson, LessonService $lessons): RedirectResponse
    {
        $lessons->save($lesson->module, $request->validated(), $lesson);

        return redirect()->route('courses.show', $lesson->module->course_id)->with('success', 'Lesson saved.');
    }

    public function togglePublish(Lesson $lesson): RedirectResponse
    {
        Gate::authorize('view', $lesson);
        Gate::authorize('update', $lesson);
        $lesson->update(['is_published' => ! $lesson->is_published]);

        return back()->with('success', $lesson->is_published ? 'Lesson published.' : 'Lesson unpublished. Students no longer see it.');
    }

    public function showLesson(Request $request, Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);
        $user = $request->user();

        $siblings = Lesson::whereHas('module', fn ($q) => $q->where('course_id', $lesson->module->course_id))
            ->when($user->isStudent(), fn ($q) => $q->where('is_published', true))
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->orderBy('modules.position')->orderBy('modules.id')->orderBy('lessons.position')->orderBy('lessons.id')
            ->pluck('lessons.id');
        $at = $siblings->search($lesson->id);

        return view('lessons.show', [
            'lesson' => $lesson,
            'course' => $lesson->module->course,
            'isCompleted' => LessonCompletion::where(['student_id' => $user->id, 'lesson_id' => $lesson->id])->exists(),
            'previousId' => $siblings->get($at - 1),
            'nextId' => $siblings->get($at + 1),
        ]);
    }

    public function download(Lesson $lesson): StreamedResponse
    {
        Gate::authorize('view', $lesson);
        abort_unless($lesson->file_path && Storage::exists($lesson->file_path), 404);

        return Storage::download($lesson->file_path, $lesson->file_name);
    }

    public function complete(Request $request, Lesson $lesson, ProgressService $progress): RedirectResponse
    {
        Gate::authorize('complete', $lesson);
        $progress->complete($request->user(), $lesson);

        return back()->with('success', 'Lesson completed.');
    }

    public function undo(Request $request, Lesson $lesson, ProgressService $progress): RedirectResponse
    {
        Gate::authorize('complete', $lesson);
        $progress->undo($request->user(), $lesson);

        return back()->with('success', 'Lesson marked as not completed.');
    }
}
