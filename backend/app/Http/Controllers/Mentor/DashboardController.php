<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\DailyLog;
use App\Models\Evaluation;
use App\Models\InternshipPlacement;
use App\Models\WeeklyReport;
use App\Services\OjtProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly OjtProgressService $progressService,
    ) {}

    public function index(Request $request): View
    {
        $supervisorId = $request->user()->id;

        $assignedPlacements = InternshipPlacement::with(['student.user', 'company'])
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $supervisorId))
            ->latest('start_date')
            ->get();

        $placementIds = $assignedPlacements->pluck('id');

        $pendingAttendance = AttendanceSession::whereIn('placement_id', $placementIds)
            ->where('status', 'pending')
            ->count();

        $pendingLogs = DailyLog::whereIn('placement_id', $placementIds)
            ->where('status', 'submitted')
            ->count();

        $pendingReports = WeeklyReport::whereIn('placement_id', $placementIds)
            ->where('status', 'submitted')
            ->count();

        $evaluatedPlacementIds = Evaluation::where('evaluator_id', $supervisorId)
            ->whereIn('placement_id', $placementIds)
            ->pluck('placement_id')
            ->unique();

        $pendingEvaluations = $assignedPlacements->whereNotIn('id', $evaluatedPlacementIds)->count();

        $counts = [
            'assignedInterns' => $assignedPlacements->pluck('student_id')->unique()->count(),
            'activeInterns' => $assignedPlacements->where('status', 'active')->pluck('student_id')->unique()->count(),
            'pendingAttendance' => $pendingAttendance,
            'pendingLogs' => $pendingLogs,
            'pendingReports' => $pendingReports,
            'pendingReviews' => $pendingAttendance + $pendingLogs + $pendingReports,
            'pendingEvaluations' => $pendingEvaluations,
        ];

        $recentInterns = $assignedPlacements->take(5)->map(fn (InternshipPlacement $placement) => [
            'placement' => $placement,
            'progress' => $this->progressService->forPlacement($placement),
        ]);

        return view('dashboards.mentor', [
            'counts' => $counts,
            'recentInterns' => $recentInterns,
        ]);
    }
}
