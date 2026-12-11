<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\DailyLog;
use App\Models\InternshipPlacement;
use App\Models\Milestone;
use App\Models\MilestoneSubmission;
use App\Models\WeeklyReport;
use Carbon\Carbon;

/**
 * Classifies internship placements into explainable risk categories
 * (low, moderate, high, critical) using schedule-based progress and
 * submission compliance rules.
 */
class StudentRiskService
{
    public const RISK_LOW = 'low';
    public const RISK_MODERATE = 'moderate';
    public const RISK_HIGH = 'high';
    public const RISK_CRITICAL = 'critical';

    public function __construct(
        private readonly OjtProgressService $progressService,
    ) {}

    /**
     * Evaluate a placement and return its risk classification + human-readable reasons.
     *
     * @return array{
     *     level: string,
     *     label: string,
     *     badge_class: string,
     *     score: int,
     *     expected_hours: float,
     *     approved_hours: float,
     *     completion_percentage: float,
     *     missing_reports: int,
     *     overdue_milestones: int,
     *     unreviewed_logs: int,
     *     reasons: list<string>
     * }
     */
    public function evaluate(InternshipPlacement $placement): array
    {
        $progress = $this->progressService->forPlacement($placement);
        $now = Carbon::now();

        $startDate = $placement->start_date ? Carbon::parse($placement->start_date) : $now->copy();
        $endDate = $placement->end_date ? Carbon::parse($placement->end_date) : $startDate->copy()->addWeeks(12);

        $totalDays = max(1, $startDate->diffInDays($endDate));
        $elapsedDays = $now->greaterThan($startDate) ? min($totalDays, $startDate->diffInDays($now)) : 0;
        $elapsedWeeks = (int) floor($elapsedDays / 7);

        $expectedHours = $placement->status === 'active'
            ? round(((float) $placement->required_hours) * ($elapsedDays / $totalDays), 1)
            : 0.0;

        $approvedHours = $progress['approved_hours'];
        $hoursGap = max(0.0, round($expectedHours - $approvedHours, 1));
        $paceRatio = $expectedHours > 0 ? ($approvedHours / $expectedHours) : 1.0;

        $submittedReports = WeeklyReport::where('placement_id', $placement->id)->count();
        $missingReports = $placement->status === 'active'
            ? max(0, $elapsedWeeks - $submittedReports)
            : 0;

        $submittedMilestoneIds = MilestoneSubmission::where('student_id', $placement->student_id)
            ->pluck('milestone_id');

        $overdueMilestones = Milestone::where('due_date', '<', $now->toDateString())
            ->whereNotIn('id', $submittedMilestoneIds)
            ->count();

        $unreviewedLogs = DailyLog::where('placement_id', $placement->id)
            ->whereIn('status', ['draft', 'revision_requested'])
            ->count();

        $lastActivity = AttendanceSession::where('placement_id', $placement->id)
            ->latest('clock_in')
            ->value('clock_in');
        $inactiveDays = ($placement->status === 'active' && $elapsedDays >= 7)
            ? ($lastActivity ? Carbon::parse($lastActivity)->diffInDays($now) : $elapsedDays)
            : 0;

        $score = 0;
        $reasons = [];

        if ($placement->status === 'active' && $expectedHours >= 16) {
            if ($paceRatio < 0.45) {
                $score += 4;
                $reasons[] = "Severely behind OJT hours ({$approvedHours} / {$expectedHours} expected hrs)";
            } elseif ($paceRatio < 0.70) {
                $score += 2;
                $reasons[] = "Behind OJT pace by {$hoursGap} hrs";
            } elseif ($paceRatio < 0.85) {
                $score += 1;
                $reasons[] = "Slightly behind schedule ({$approvedHours} / {$expectedHours} expected hrs)";
            }
        }

        if ($missingReports >= 2) {
            $score += 3;
            $reasons[] = "{$missingReports} missing weekly reports";
        } elseif ($missingReports === 1) {
            $score += 1;
            $reasons[] = '1 missing weekly report';
        }

        if ($overdueMilestones >= 2) {
            $score += 3;
            $reasons[] = "{$overdueMilestones} overdue milestones";
        } elseif ($overdueMilestones === 1) {
            $score += 2;
            $reasons[] = '1 overdue milestone';
        }

        if ($unreviewedLogs >= 3) {
            $score += 2;
            $reasons[] = "{$unreviewedLogs} draft/revision-pending daily logs";
        } elseif ($unreviewedLogs >= 1) {
            $score += 1;
            $reasons[] = "{$unreviewedLogs} incomplete daily log(s)";
        }

        if ($inactiveDays >= 10) {
            $score += 3;
            $reasons[] = "No attendance recorded for {$inactiveDays} days";
        }

        if ($placement->status === 'completed' || $progress['percentage'] >= 100) {
            $score = 0;
            $reasons = ['Completed required OJT hours'];
        }

        [$level, $label, $badgeClass] = match (true) {
            $score >= 6 => [self::RISK_CRITICAL, 'Critical', 'bg-danger'],
            $score >= 4 => [self::RISK_HIGH, 'High Risk', 'bg-warning text-dark'],
            $score >= 2 => [self::RISK_MODERATE, 'Moderate Risk', 'bg-info text-dark'],
            default => [self::RISK_LOW, 'Low Risk', 'bg-success'],
        };

        if (empty($reasons)) {
            $reasons[] = 'On schedule and submissions up to date';
        }

        return [
            'level' => $level,
            'label' => $label,
            'badge_class' => $badgeClass,
            'score' => $score,
            'expected_hours' => $expectedHours,
            'approved_hours' => $approvedHours,
            'completion_percentage' => $progress['percentage'],
            'missing_reports' => $missingReports,
            'overdue_milestones' => $overdueMilestones,
            'unreviewed_logs' => $unreviewedLogs,
            'reasons' => $reasons,
        ];
    }
}
