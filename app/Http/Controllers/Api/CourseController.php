<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BatchRequest;
use App\Http\Requests\CourseRequest;
use App\Http\Resources\BatchResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\EnrolmentResource;
use App\Models\Batch;
use App\Models\Course;
use App\Services\CourseOutline;
use App\Services\CourseReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'string']]);

        return CourseResource::collection(
            Course::visibleTo($request->user())->with('instructor:id,name')
                ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereAny(['title', 'code'], 'like', "%$term%"))
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->orderBy('title')->paginate(15)->withQueryString()
        );
    }

    public function show(Request $request, Course $course, CourseOutline $outline): CourseResource
    {
        Gate::authorize('view', $course);

        return new CourseResource($outline->load($course, $request->user()));
    }

    public function store(CourseRequest $request): CourseResource
    {
        return new CourseResource(Course::create($request->validated())->load('instructor'));
    }

    public function update(CourseRequest $request, Course $course): CourseResource
    {
        $course->update($request->validated());

        return new CourseResource($course->load('instructor'));
    }

    public function students(Request $request, Course $course, CourseReport $report): AnonymousResourceCollection
    {
        Gate::authorize('view', $course);
        Gate::authorize('viewReports', $course);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'batch_id' => ['nullable', 'integer']]);

        return EnrolmentResource::collection($report->students($course, $request->user(), $filters));
    }

    public function storeBatch(BatchRequest $request, Course $course): BatchResource
    {
        return new BatchResource($course->batches()->create($request->validated()));
    }

    public function updateBatch(BatchRequest $request, Batch $batch): BatchResource
    {
        $batch->update($request->validated());

        return new BatchResource($batch);
    }
}
