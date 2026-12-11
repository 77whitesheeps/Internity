<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\InternshipPlacement;
use App\Models\Milestone;
use App\Models\MilestoneSubmission;
use App\Models\WeeklyReport;
use Carbon\Carbon;

/**
 * Computes OJT hour progress and completion metrics via Eloquent ORM aggregates.
 * Only `approved` attendance sessions count toward official OJT hours.
 */
class OjtProgressService
{
    /**
     * @return array{
     *     required_hours: float,
     *     approved_minutes: int,
     *     approved_hours: float,
     *     pending_hours: float,
     *     remaining_hours: float,
     *     percentage: float,
     *     approved_reports: int,
     *     total_reports: int,
     *     completed_milestones: int,
     *     total_milestones: int,
     *     attendance_module_ready: bool
     * }
     */
    public function forPlacement(?InternshipPlacement $placement): array
    {
        $requiredHours = $placement ? (float) $placement->required_hours : 0.0;

        if (! $placement) {
            return [
                'required_hours' => 0.0,
                'approved_minutes' => 0,
                'approved_hours' => 0.0,
                'pending_hours' => 0.0,
                'remaining_hours' => 0.0,
                'percentage' => 0.0,
                'approved_reports' => 0,
                'total_reports' => 0,
                'completed_milestones' => 0,
                'total_milestones' => Milestone::count(),
                'attendance_module_ready' => true,
            ];
        }

        $approvedMinutes = (int) AttendanceSession::where('placement_id', $placement->id)
            ->where('status', 'approved')
            ->sum('rendered_minutes');

        $pendingMinutes = (int) AttendanceSession::where('placement_id', $placement->id)
            ->where('status', 'pending')
            ->sum('rendered_minutes');

        $approvedHours = round($approvedMinutes / 60, 2);
        $pendingHours = round($pendingMinutes / 60, 2);
        $remainingHours = max(0.0, round($requiredHours - $approvedHours, 2));
        $percentage = $requiredHours > 0
            ? min(100.0, round(($approvedHours / $requiredHours) * 100, 1))
            : 0.0;

        $totalReports = WeeklyReport::where('placement_id', $placement->id)->count();
        $approvedReports = WeeklyReport::where('placement_id', $placement->id)
            ->where('status', 'approved')
            ->count();

        $totalMilestones = Milestone::count();
        $completedMilestones = MilestoneSubmission::where('student_id', $placement->student_id)
            ->whereIn('status', ['submitted', 'graded'])
            ->count();

        return [
            'required_hours' => $requiredHours,
            'approved_minutes' => $approvedMinutes,
            'approved_hours' => $approvedHours,
            'pending_hours' => $pendingHours,
            'remaining_hours' => $remainingHours,
            'percentage' => $percentage,
            'approved_reports' => $approvedReports,
            'total_reports' => $totalReports,
            'completed_milestones' => $completedMilestones,
            'total_milestones' => $totalMilestones,
            'attendance_module_ready' => true,
        ];
    }

    /**
     * Build weekly approved hours buckets over the last N weeks for Chart.js.
     *
     * @param  array<int>|null  $placementIds
     * @return array{labels: list<string>, hours: list<float>}
     */
    public function weeklyApprovedHoursSeries(?array $placementIds, int $weeks = 6): array
    {
        $now = Carbon::now()->startOfWeek();
        $buckets = [];
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = $now->copy()->subWeeks($i);
            $buckets[$weekStart->format('o-W')] = [
                'label' => $weekStart->format('M d'),
                'minutes' => 0,
            ];
        }

        if ($placementIds !== null && empty($placementIds)) {
            return [
                'labels' => array_column($buckets, 'label'),
                'hours' => array_fill(0, count($buckets), 0.0),
            ];
        }

        $since = $now->copy()->subWeeks($weeks - 1)->startOfDay();

        $sessions = AttendanceSession::query()
            ->where('status', 'approved')
            ->where('clock_in', '>=', $since)
            ->when($placementIds !== null, fn ($q) => $q->whereIn('placement_id', $placementIds))
            ->get(['clock_in', 'rendered_minutes']);

        foreach ($sessions as $session) {
            $key = $session->clock_in->copy()->startOfWeek()->format('o-W');
            if (isset($buckets[$key])) {
                $buckets[$key]['minutes'] += (int) $session->rendered_minutes;
            }
        }

        return [
            'labels' => array_values(array_column($buckets, 'label')),
            'hours' => array_values(array_map(
                fn (array $b) => round($b['minutes'] / 60, 2),
                $buckets
            )),
        ];
    }
}
