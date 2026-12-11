<?php

namespace App\Http\Controllers;

use App\Models\InternshipPlacement;
use App\Models\Role;
use App\Services\OjtProgressService;
use App\Services\StudentRiskService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardAnalyticsController extends Controller
{
    public function __construct(
        private readonly OjtProgressService $progressService,
        private readonly StudentRiskService $riskService,
    ) {}

    /**
     * Role-aware JSON endpoint supplying datasets for Chart.js dashboard visualizations.
     */
    public function charts(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->role?->name;

        if ($role === 'student') {
            $placement = $user->studentProfile?->activePlacement();
            $placementIds = $placement ? [$placement->id] : [];
            $progress = $this->progressService->forPlacement($placement);
            $weekly = $this->progressService->weeklyApprovedHoursSeries($placementIds, 6);

            return response()->json([
                'role' => 'student',
                'weekly_hours' => $weekly,
                'completion' => [
                    'approved' => $progress['approved_hours'],
                    'pending' => $progress['pending_hours'],
                    'remaining' => $progress['remaining_hours'],
                ],
            ]);
        }

        if (in_array($role, ['faculty_advisor', 'industry_mentor'], true)) {
            $placements = InternshipPlacement::with('student')
                ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $user->id))
                ->get();

            $placementIds = $placements->pluck('id')->all();
            $weekly = $this->progressService->weeklyApprovedHoursSeries($placementIds, 6);

            $riskCounts = [
                'low' => 0,
                'moderate' => 0,
                'high' => 0,
                'critical' => 0,
            ];

            foreach ($placements as $placement) {
                $level = $this->riskService->evaluate($placement)['level'];
                $riskCounts[$level]++;
            }

            return response()->json([
                'role' => $role,
                'weekly_hours' => $weekly,
                'risk_distribution' => [
                    'labels' => ['Low Risk', 'Moderate Risk', 'High Risk', 'Critical'],
                    'values' => [
                        $riskCounts['low'],
                        $riskCounts['moderate'],
                        $riskCounts['high'],
                        $riskCounts['critical'],
                    ],
                ],
            ]);
        }

        // Administrator overview
        $roleCounts = Role::withCount('users')
            ->whereIn('name', ['student', 'faculty_advisor', 'industry_mentor', 'administrator'])
            ->pluck('users_count', 'name');

        $weekly = $this->progressService->weeklyApprovedHoursSeries(null, 6);

        return response()->json([
            'role' => 'administrator',
            'weekly_hours' => $weekly,
            'users_by_role' => [
                'labels' => ['Students', 'Faculty Advisors', 'Industry Mentors', 'Administrators'],
                'values' => [
                    (int) ($roleCounts['student'] ?? 0),
                    (int) ($roleCounts['faculty_advisor'] ?? 0),
                    (int) ($roleCounts['industry_mentor'] ?? 0),
                    (int) ($roleCounts['administrator'] ?? 0),
                ],
            ],
        ]);
    }
}
