<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\CourseReport;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function dashboard(Request $request, DashboardService $dashboard): View
    {
        return view('dashboard', $dashboard->for($request->user()));
    }

    /** The signed-in student's own record. No student id is accepted from the URL. */
    public function progress(Request $request, CourseReport $report): View
    {
        abort_unless($request->user()->isStudent(), 403);
        $student = $request->user();

        return view('progress', [
            'enrolments' => $report->forStudent($student, 10),
            'attendances' => Attendance::where('attendances.student_id', $student->id)
                ->with(['liveClass.course:id,code,title', 'batch:id,name'])
                ->join('live_classes', 'live_classes.id', '=', 'attendances.live_class_id')
                ->orderByDesc('live_classes.starts_at')->select('attendances.*')
                ->paginate(10, pageName: 'classes')->withQueryString(),
        ]);
    }
}
