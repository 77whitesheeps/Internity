<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\DailyLog;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyLogReviewController extends Controller
{
    private const VALID_STATUSES = ['submitted', 'under_review', 'approved', 'revision_requested'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $prefix = $user->role?->name === 'faculty_advisor' ? 'faculty' : 'mentor';

        $studentId = $request->integer('student_id') ?: null;
        $status = (string) $request->query('status', '');
        $date = (string) $request->query('date', '');

        $logs = $this->queryLogs($user->id, $studentId, $status, $date);

        $students = StudentProfile::with('user')
            ->whereHas('internshipPlacements.supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $user->id))
            ->orderBy('student_number')
            ->get();

        return view('supervisor.logs.index', [
            'logs' => $logs,
            'students' => $students,
            'studentId' => $studentId,
            'status' => $status,
            'date' => $date,
            'statuses' => self::VALID_STATUSES,
            'routePrefix' => $prefix,
        ]);
    }

    /**
     * AJAX JSON filter endpoint for daily logs by student, status, and date.
     */
    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        $prefix = $user->role?->name === 'faculty_advisor' ? 'faculty' : 'mentor';

        $logs = $this->queryLogs(
            $user->id,
            $request->integer('student_id') ?: null,
            (string) $request->query('status', ''),
            (string) $request->query('date', '')
        );

        return response()->json([
            'count' => $logs->count(),
            'data' => $logs->map(fn (DailyLog $log) => [
                'id' => $log->id,
                'student_name' => $log->student?->user?->name ?? 'Unknown',
                'student_number' => $log->student?->student_number ?? '',
                'log_date' => $log->log_date?->format('M d, Y') ?? '—',
                'tasks_completed' => $log->tasks_completed,
                'challenges' => $log->challenges ?? '',
                'learnings' => $log->learnings ?? '',
                'status' => $log->status,
                'feedback' => $log->feedback ?? '',
                'reviewer' => $log->reviewer?->name ?? '',
                'review_url' => route("{$prefix}.logs.review", $log),
            ])->values(),
        ]);
    }

    /**
     * Approve or request revisions on a daily log with supervisor feedback (AJAX).
     */
    public function review(Request $request, DailyLog $log): JsonResponse
    {
        $isAssigned = $log->placement()
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $request->user()->id))
            ->exists();

        abort_unless($isAssigned, 403, 'You are not assigned to review this student\'s log.');

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'revision_requested'])],
            'feedback' => [
                Rule::requiredIf(fn () => $request->input('status') === 'revision_requested'),
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $log->update([
            'status' => $validated['status'],
            'feedback' => $validated['feedback'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return response()->json([
            'message' => $validated['status'] === 'approved'
                ? 'Daily accomplishment log approved.'
                : 'Revision requested with feedback.',
            'log_id' => $log->id,
            'status' => $log->status,
            'feedback' => $log->feedback,
            'reviewer' => $request->user()->name,
        ]);
    }

    private function queryLogs(int $supervisorId, ?int $studentId, string $status, string $date): Collection
    {
        return DailyLog::with(['student.user', 'placement.company', 'reviewer'])
            ->where('status', '!=', 'draft')
            ->whereHas('placement.supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $supervisorId))
            ->when($studentId, fn (Builder $q) => $q->where('student_id', $studentId))
            ->when(in_array($status, self::VALID_STATUSES, true), fn (Builder $q) => $q->where('status', $status))
            ->when($date !== '', fn (Builder $q) => $q->whereDate('log_date', $date))
            ->latest('log_date')
            ->get();
    }
}
