<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\DailyLog;
use App\Models\InternshipPlacement;
use App\Models\Milestone;
use App\Models\MilestoneSubmission;
use App\Models\WeeklyReport;
use App\Services\OjtProgressService;
use App\Services\StudentRiskService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly OjtProgressService $progressService,
        private readonly StudentRiskService $riskService,
    ) {}

    public function index(Request $request): View
    {
        $supervisorId = $request->user()->id;

        $assignedPlacements = InternshipPlacement::with(['student.user', 'company'])
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $supervisorId))
            ->latest('start_date')
            ->get();

        $placementIds = $assignedPlacements->pluck('id');
        $studentIds = $assignedPlacements->pluck('student_id')->unique();

        $atRiskList = $assignedPlacements->map(function (InternshipPlacement $placement) {
            return [
                'placement' => $placement,
                'risk' => $this->riskService->evaluate($placement),
            ];
        });

        $needsIntervention = $atRiskList->filter(
            fn (array $item) => in_array($item['risk']['level'], [StudentRiskService::RISK_HIGH, StudentRiskService::RISK_CRITICAL], true)
        );

        $onTrackCount = $atRiskList->filter(
            fn (array $item) => $item['risk']['level'] === StudentRiskService::RISK_LOW
        )->count();

        $pendingAttendance = AttendanceSession::whereIn('placement_id', $placementIds)
            ->where('status', 'pending')
            ->count();

        $pendingLogs = DailyLog::whereIn('placement_id', $placementIds)
            ->where('status', 'submitted')
            ->count();

        $pendingReports = WeeklyReport::whereIn('placement_id', $placementIds)
            ->where('status', 'submitted')
            ->count();

        $totalMilestones = Milestone::count();
        $completedMilestoneSubmissions = MilestoneSubmission::whereIn('student_id', $studentIds)
            ->whereIn('status', ['submitted', 'graded'])
            ->count();

        $counts = [
            'assignedStudents' => $studentIds->count(),
            'activeInterns' => $assignedPlacements->where('status', 'active')->pluck('student_id')->unique()->count(),
            'onTrack' => $onTrackCount,
            'needsIntervention' => $needsIntervention->count(),
            'pendingAttendance' => $pendingAttendance,
            'pendingLogs' => $pendingLogs,
            'pendingReports' => $pendingReports,
            'pendingReviews' => $pendingAttendance + $pendingLogs + $pendingReports,
            'totalMilestones' => $totalMilestones,
            'completedMilestoneSubmissions' => $completedMilestoneSubmissions,
        ];

        $recentStudents = $assignedPlacements->take(5)->map(fn (InternshipPlacement $placement) => [
            'placement' => $placement,
            'progress' => $this->progressService->forPlacement($placement),
        ]);

        return view('dashboards.faculty', [
            'counts' => $counts,
            'recentStudents' => $recentStudents,
            'atRiskStudents' => $needsIntervention->sortByDesc(fn ($i) => $i['risk']['score'])->take(5),
        ]);
    }
}
