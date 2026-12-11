<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\WeeklyReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WeeklyReportReviewController extends Controller
{
    private const VALID_STATUSES = ['submitted', 'approved', 'revision_requested', 'rejected'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $prefix = $user->role?->name === 'faculty_advisor' ? 'faculty' : 'mentor';
        $status = (string) $request->query('status', '');

        $reports = WeeklyReport::with(['student.user', 'placement.company', 'reviewer'])
            ->whereHas('placement.supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $user->id))
            ->when(in_array($status, self::VALID_STATUSES, true), fn (Builder $q) => $q->where('status', $status))
            ->latest('submitted_at')
            ->get();

        return view('supervisor.reports.index', [
            'reports' => $reports,
            'status' => $status,
            'statuses' => self::VALID_STATUSES,
            'routePrefix' => $prefix,
        ]);
    }

    public function review(Request $request, WeeklyReport $report): JsonResponse|RedirectResponse
    {
        $isAssigned = $report->placement()
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $request->user()->id))
            ->exists();

        abort_unless($isAssigned, 403, 'You are not assigned to review this student\'s weekly report.');

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'revision_requested', 'rejected'])],
            'comments' => [
                Rule::requiredIf(fn () => in_array($request->input('status'), ['revision_requested', 'rejected'], true)),
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $report->update([
            'status' => $validated['status'],
            'comments' => $validated['comments'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $message = match ($validated['status']) {
            'approved' => "Week {$report->week_number} report approved.",
            'revision_requested' => "Revision requested for Week {$report->week_number} report.",
            default => "Week {$report->week_number} report rejected.",
        };

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'report_id' => $report->id,
                'status' => $report->status,
                'comments' => $report->comments,
            ]);
        }

        $prefix = $request->user()->role?->name === 'faculty_advisor' ? 'faculty' : 'mentor';

        return redirect()->route("{$prefix}.reports.index")->with('status', $message);
    }
}
