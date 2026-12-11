<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\DailyLog;
use App\Models\Milestone;
use App\Models\WeeklyReport;
use App\Services\OjtProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly OjtProgressService $progressService,
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        $placement = $student?->activePlacement();
        $progress = $this->progressService->forPlacement($placement);

        $activeSession = $student
            ? AttendanceSession::where('student_id', $student->id)
                ->where('status', 'active')
                ->latest('clock_in')
                ->first()
            : null;

        $recentSessions = $student
            ? AttendanceSession::where('student_id', $student->id)
                ->latest('clock_in')
                ->take(5)
                ->get()
            : collect();

        $recentLogs = $student
            ? DailyLog::where('student_id', $student->id)
                ->latest('log_date')
                ->take(4)
                ->get()
            : collect();

        $recentReports = $student
            ? WeeklyReport::where('student_id', $student->id)
                ->latest('week_number')
                ->take(4)
                ->get()
            : collect();

        $upcomingMilestones = Milestone::where('due_date', '>=', now()->toDateString())
            ->orderBy('due_date')
            ->take(4)
            ->get();

        $supervisorCount = $placement ? $placement->supervisorAssignments->count() : 0;

        return view('dashboards.student', [
            'student' => $student,
            'placement' => $placement,
            'progress' => $progress,
            'activeSession' => $activeSession,
            'recentSessions' => $recentSessions,
            'recentLogs' => $recentLogs,
            'recentReports' => $recentReports,
            'upcomingMilestones' => $upcomingMilestones,
            'supervisorCount' => $supervisorCount,
        ]);
    }
}
