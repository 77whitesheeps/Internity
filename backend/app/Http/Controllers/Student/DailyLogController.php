<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\DailyLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyLogController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $placement = $student->activePlacement();
        $logs = DailyLog::with('reviewer')
            ->where('student_id', $student->id)
            ->latest('log_date')
            ->get();

        return view('student.logs.index', [
            'student' => $student,
            'placement' => $placement,
            'logs' => $logs,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $placement = $student->activePlacement();
        if (! $placement) {
            return $this->errorResponse($request, 'You must have an internship placement before submitting daily logs.', 422);
        }

        $validated = $request->validate([
            'log_date' => [
                'required',
                'date',
                'before_or_equal:today',
                Rule::unique('daily_logs', 'log_date')->where('placement_id', $placement->id),
            ],
            'tasks_completed' => ['required', 'string', 'min:10', 'max:5000'],
            'challenges' => ['nullable', 'string', 'max:3000'],
            'learnings' => ['nullable', 'string', 'max:3000'],
            'submit_action' => ['nullable', Rule::in(['draft', 'submit'])],
        ], [
            'log_date.unique' => 'You already recorded a daily log for this date.',
        ]);

        $status = ($validated['submit_action'] ?? 'submit') === 'draft' ? 'draft' : 'submitted';

        $log = DailyLog::create([
            'student_id' => $student->id,
            'placement_id' => $placement->id,
            'log_date' => $validated['log_date'],
            'tasks_completed' => $validated['tasks_completed'],
            'challenges' => $validated['challenges'] ?? null,
            'learnings' => $validated['learnings'] ?? null,
            'status' => $status,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $status === 'draft' ? 'Daily log saved as draft.' : 'Daily log submitted for review.',
                'log' => $log,
            ], 201);
        }

        return redirect()
            ->route('student.logs.index')
            ->with('status', $status === 'draft' ? 'Daily log saved as draft.' : 'Daily log submitted for review.');
    }

    public function update(Request $request, DailyLog $log): RedirectResponse|JsonResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student && $log->student_id === $student->id, 403, 'Unauthorized.');
        abort_unless($log->isEditableByStudent(), 403, 'This daily log can no longer be edited.');

        $validated = $request->validate([
            'tasks_completed' => ['required', 'string', 'min:10', 'max:5000'],
            'challenges' => ['nullable', 'string', 'max:3000'],
            'learnings' => ['nullable', 'string', 'max:3000'],
            'submit_action' => ['nullable', Rule::in(['draft', 'submit'])],
        ]);

        $status = ($validated['submit_action'] ?? 'submit') === 'draft' ? 'draft' : 'submitted';

        $log->update([
            'tasks_completed' => $validated['tasks_completed'],
            'challenges' => $validated['challenges'] ?? null,
            'learnings' => $validated['learnings'] ?? null,
            'status' => $status,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $status === 'draft' ? 'Draft updated.' : 'Daily log submitted for review.',
                'log' => $log->fresh(),
            ]);
        }

        return redirect()
            ->route('student.logs.index')
            ->with('status', $status === 'draft' ? 'Draft updated.' : 'Daily log submitted for review.');
    }

    public function destroy(Request $request, DailyLog $log): RedirectResponse|JsonResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student && $log->student_id === $student->id, 403, 'Unauthorized.');
        abort_unless($log->status === 'draft', 403, 'Only draft logs may be deleted.');

        $log->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Draft log deleted.']);
        }

        return redirect()->route('student.logs.index')->with('status', 'Draft log deleted.');
    }

    private function errorResponse(Request $request, string $message, int $code): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $code);
        }

        return back()->withErrors(['log_date' => $message]);
    }
}
