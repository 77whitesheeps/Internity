<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\StudentProfile;
use App\Services\OjtProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceReviewController extends Controller
{
    private const VALID_STATUSES = ['pending', 'approved', 'rejected', 'active'];

    public function __construct(
        private readonly OjtProgressService $progressService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isFaculty = $user->role?->name === 'faculty_advisor';
        $prefix = $isFaculty ? 'faculty' : 'mentor';

        $status = (string) $request->query('status', '');
        $studentId = $request->integer('student_id') ?: null;

        $sessions = AttendanceSession::with(['student.user', 'placement.company', 'approver'])
            ->whereHas('placement.supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $user->id))
            ->when(in_array($status, self::VALID_STATUSES, true), fn (Builder $q) => $q->where('status', $status))
            ->when($studentId, fn (Builder $q) => $q->where('student_id', $studentId))
            ->latest('clock_in')
            ->get();

        $students = StudentProfile::with('user')
            ->whereHas('internshipPlacements.supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $user->id))
            ->orderBy('student_number')
            ->get();

        return view('supervisor.attendance.index', [
            'sessions' => $sessions,
            'students' => $students,
            'status' => $status,
            'studentId' => $studentId,
            'statuses' => self::VALID_STATUSES,
            'routePrefix' => $prefix,
        ]);
    }

    /**
     * Transactionally approve a pending attendance session for an assigned student.
     */
    public function approve(Request $request, AttendanceSession $session): JsonResponse
    {
        $this->authorizeSupervisor($request, $session);

        $updated = DB::transaction(function () use ($request, $session) {
            $locked = AttendanceSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                return null;
            }

            $locked->update([
                'status' => 'approved',
                'rejection_reason' => null,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            return $locked->fresh(['approver', 'placement']);
        });

        if (! $updated) {
            return response()->json([
                'message' => 'Only pending attendance sessions can be approved.',
            ], 422);
        }

        return response()->json([
            'message' => 'Attendance session approved and added to OJT total.',
            'session_id' => $updated->id,
            'status' => $updated->status,
            'approver' => $updated->approver?->name,
            'progress' => $this->progressService->forPlacement($updated->placement),
        ]);
    }

    /**
     * Transactionally reject a pending attendance session with a mandatory reason.
     */
    public function reject(Request $request, AttendanceSession $session): JsonResponse
    {
        $this->authorizeSupervisor($request, $session);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $updated = DB::transaction(function () use ($request, $session, $validated) {
            $locked = AttendanceSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                return null;
            }

            $locked->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            return $locked->fresh(['approver']);
        });

        if (! $updated) {
            return response()->json([
                'message' => 'Only pending attendance sessions can be rejected.',
            ], 422);
        }

        return response()->json([
            'message' => 'Attendance session rejected.',
            'session_id' => $updated->id,
            'status' => $updated->status,
            'rejection_reason' => $updated->rejection_reason,
            'approver' => $updated->approver?->name,
        ]);
    }

    private function authorizeSupervisor(Request $request, AttendanceSession $session): void
    {
        $isAssigned = $session->placement()
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $request->user()->id))
            ->exists();

        abort_unless($isAssigned, 403, 'You are not assigned to supervise this student.');
    }
}
