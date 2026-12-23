<?php

namespace App\Http\Controllers\Api;

use App\Enums\EnrolmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnrolmentRequest;
use App\Http\Requests\EnrolmentStatusRequest;
use App\Http\Requests\EnrolmentTransferRequest;
use App\Http\Resources\EnrolmentResource;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use App\Services\CourseReport;
use App\Services\EnrolmentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class EnrolmentController extends Controller
{
    private const RELATIONS = ['student', 'course', 'batch'];

    public function __construct(private readonly EnrolmentService $enrolments) {}

    /** Staff see enrolments in their courses, students see their own. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return EnrolmentResource::collection(
            Enrolment::visibleTo($request->user())->with(self::RELATIONS)->latest('id')->paginate(15)
        );
    }

    /** The signed-in student's own progress and attendance. It takes no student id on purpose. */
    public function mine(Request $request, CourseReport $report): AnonymousResourceCollection
    {
        abort_unless($request->user()->isStudent(), 403, 'Only students have a progress record.');

        return EnrolmentResource::collection($report->forStudent($request->user()));
    }

    public function show(Enrolment $enrolment): EnrolmentResource
    {
        Gate::authorize('view', $enrolment);

        return new EnrolmentResource($enrolment->load(self::RELATIONS));
    }

    public function store(EnrolmentRequest $request): EnrolmentResource
    {
        $enrolment = $this->enrolments->enrol(
            User::findOrFail($request->validated('student_id')),
            Course::findOrFail($request->validated('course_id')),
            Batch::find($request->validated('batch_id')),
            $request->user(),
        );

        return new EnrolmentResource($enrolment->load(self::RELATIONS));
    }

    public function transfer(EnrolmentTransferRequest $request, Enrolment $enrolment): EnrolmentResource
    {
        $moved = $this->enrolments->transfer(
            $enrolment, Batch::findOrFail($request->validated('batch_id')), $request->validated('reason'), $request->user(),
        );

        return new EnrolmentResource($moved->load(self::RELATIONS));
    }

    public function status(EnrolmentStatusRequest $request, Enrolment $enrolment): EnrolmentResource
    {
        $changed = $this->enrolments->changeStatus(
            $enrolment, EnrolmentStatus::from($request->validated('status')), $request->validated('reason'), $request->user(),
        );

        return new EnrolmentResource($changed->load(self::RELATIONS));
    }
}
