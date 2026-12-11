<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\InternshipPlacement;
use App\Services\StudentRiskService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RiskMonitoringController extends Controller
{
    private const RISK_LEVELS = [
        StudentRiskService::RISK_LOW,
        StudentRiskService::RISK_MODERATE,
        StudentRiskService::RISK_HIGH,
        StudentRiskService::RISK_CRITICAL,
    ];

    public function __construct(
        private readonly StudentRiskService $riskService,
    ) {}

    public function index(Request $request): View
    {
        $riskFilter = (string) $request->query('risk', '');
        $search = trim((string) $request->query('search', ''));

        $allEvaluated = $this->evaluatedPlacements($request->user()->id);
        $filtered = $this->applyFilters($allEvaluated, $riskFilter, $search);

        $summary = [
            'total' => $allEvaluated->count(),
            'low' => $allEvaluated->where('risk.level', StudentRiskService::RISK_LOW)->count(),
            'moderate' => $allEvaluated->where('risk.level', StudentRiskService::RISK_MODERATE)->count(),
            'high' => $allEvaluated->where('risk.level', StudentRiskService::RISK_HIGH)->count(),
            'critical' => $allEvaluated->where('risk.level', StudentRiskService::RISK_CRITICAL)->count(),
        ];

        return view('supervisor.risk.index', [
            'records' => $filtered,
            'summary' => $summary,
            'riskFilter' => $riskFilter,
            'search' => $search,
            'riskLevels' => self::RISK_LEVELS,
        ]);
    }

    /**
     * AJAX JSON endpoint to filter students by risk category and search term.
     */
    public function data(Request $request): JsonResponse
    {
        $riskFilter = (string) $request->query('risk', '');
        $search = trim((string) $request->query('search', ''));

        $allEvaluated = $this->evaluatedPlacements($request->user()->id);
        $filtered = $this->applyFilters($allEvaluated, $riskFilter, $search);

        return response()->json([
            'count' => $filtered->count(),
            'data' => $filtered->values(),
        ]);
    }

    private function evaluatedPlacements(int $supervisorId): Collection
    {
        $placements = InternshipPlacement::with(['student.user', 'company'])
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $supervisorId))
            ->latest('start_date')
            ->get();

        return $placements->map(function (InternshipPlacement $placement): array {
            $risk = $this->riskService->evaluate($placement);
            $student = $placement->student;

            return [
                'placement_id' => $placement->id,
                'student_id' => $student->id,
                'student_name' => $student->user?->name ?? 'Unknown',
                'student_number' => $student->student_number,
                'program' => $student->program,
                'company_name' => $placement->company?->company_name ?? 'Unassigned',
                'status' => $placement->status,
                'required_hours' => (float) $placement->required_hours,
                'risk' => $risk,
                'detail_url' => route('faculty.students.show', $student),
                'pdf_url' => route('reports.student.pdf', $student),
            ];
        })->sortByDesc(fn (array $item) => $item['risk']['score'])->values();
    }

    private function applyFilters(Collection $items, string $riskFilter, string $search): Collection
    {
        return $items
            ->when(in_array($riskFilter, self::RISK_LEVELS, true), fn (Collection $c) => $c->filter(
                fn (array $item) => $item['risk']['level'] === $riskFilter
            ))
            ->when($search !== '', fn (Collection $c) => $c->filter(function (array $item) use ($search) {
                $needle = strtolower($search);

                return str_contains(strtolower($item['student_name']), $needle)
                    || str_contains(strtolower($item['student_number']), $needle)
                    || str_contains(strtolower($item['company_name']), $needle);
            }));
    }
}
