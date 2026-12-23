<?php

namespace App\Http\Controllers\Api;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceOverrideRequest;
use App\Http\Requests\CancelLiveClassRequest;
use App\Http\Requests\LiveClassRequest;
use App\Http\Requests\RecordingRequest;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\LiveClassResource;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\LiveClass;
use App\Services\AttendanceService;
use App\Services\LiveClassService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class LiveClassController extends Controller
{
    private const RELATIONS = ['course', 'batch', 'instructor'];

    public function __construct(private readonly LiveClassService $liveClasses) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $when = $request->validate(['when' => ['nullable', 'in:upcoming,past']])['when'] ?? 'upcoming';

        return LiveClassResource::collection(
            LiveClass::visibleTo($request->user())->with(self::RELATIONS)
                ->when($when === 'past', fn ($q) => $q->past()->orderByDesc('starts_at'), fn ($q) => $q->upcoming()->orderBy('starts_at'))
                ->paginate(15)->withQueryString()
        );
    }

    public function show(LiveClass $liveClass): LiveClassResource
    {
        Gate::authorize('view', $liveClass);

        return $this->resource($liveClass);
    }

    public function store(LiveClassRequest $request, Course $course): LiveClassResource
    {
        return $this->resource($this->liveClasses->schedule($course, $request->classData(), $request->user()));
    }

    public function update(LiveClassRequest $request, LiveClass $liveClass): LiveClassResource
    {
        Gate::authorize('manage', $liveClass);

        return $this->resource($this->liveClasses->reschedule($liveClass, $request->classData()));
    }

    public function start(Request $request, LiveClass $liveClass): LiveClassResource
    {
        Gate::authorize('manage', $liveClass);

        return $this->resource($this->liveClasses->start($liveClass, $request->user()));
    }

    public function complete(Request $request, LiveClass $liveClass): LiveClassResource
    {
        Gate::authorize('manage', $liveClass);

        return $this->resource($this->liveClasses->complete($liveClass, $request->user()));
    }

    public function cancel(CancelLiveClassRequest $request, LiveClass $liveClass): LiveClassResource
    {
        return $this->resource($this->liveClasses->cancel($liveClass, $request->user(), $request->validated('reason')));
    }

    public function recording(RecordingRequest $request, LiveClass $liveClass): LiveClassResource
    {
        return $this->resource($this->liveClasses->attachRecording($liveClass, $request->validated('recording_url')));
    }

    public function join(Request $request, LiveClass $liveClass): JsonResponse
    {
        Gate::authorize('view', $liveClass);

        return response()->json([
            'join_url' => $this->liveClasses->join($liveClass, $request->user(), asHost: ! $request->user()->isStudent()),
        ])->header('Cache-Control', 'no-store');
    }

    public function attendance(LiveClass $liveClass): AnonymousResourceCollection
    {
        Gate::authorize('manage', $liveClass);

        return AttendanceResource::collection(
            $liveClass->attendances()->with(['student', 'batch'])->orderBy('id')->paginate(50)
        );
    }

    public function override(AttendanceOverrideRequest $request, Attendance $attendance, AttendanceService $service): AttendanceResource
    {
        $status = $request->validated('status');
        $service->override($attendance, $status ? AttendanceStatus::from($status) : null, $request->validated('note'), $request->user());

        return new AttendanceResource($attendance->load(['student', 'batch']));
    }

    private function resource(LiveClass $liveClass): LiveClassResource
    {
        return new LiveClassResource($liveClass->load(self::RELATIONS));
    }
}
