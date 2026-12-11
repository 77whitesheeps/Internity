<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Services\OjtProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private const VALID_STATUSES = ['active', 'pending', 'approved', 'rejected'];

    public function __construct(
        private readonly OjtProgressService $progressService,
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $placement = $student->activePlacement();
        $status = (string) $request->query('status', '');

        $activeSession = AttendanceSession::where('student_id', $student->id)
            ->where('status', 'active')
            ->latest('clock_in')
            ->first();

        $sessions = AttendanceSession::with('approver')
            ->where('student_id', $student->id)
            ->when(in_array($status, self::VALID_STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest('clock_in')
            ->get();

        $progress = $this->progressService->forPlacement($placement);

        return view('student.attendance.index', [
            'student' => $student,
            'placement' => $placement,
            'activeSession' => $activeSession,
            'sessions' => $sessions,
            'progress' => $progress,
            'status' => $status,
            'statuses' => self::VALID_STATUSES,
        ]);
    }

    /**
     * Clock in using server-generated timestamp; prevents duplicate active sessions.
     */
    public function clockIn(Request $request): JsonResponse
    {
        $student = $request->user()->studentProfile;
        if (! $student) {
            return response()->json(['message' => 'Student profile not found.'], 404);
        }

        $placement = $student->activePlacement();
        if (! $placement || $placement->status !== 'active') {
            return response()->json([
                'message' => 'You need an active internship placement before clocking in.',
            ], 422);
        }

        $result = DB::transaction(function () use ($student, $placement) {
            $existing = AttendanceSession::where('student_id', $student->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return null;
            }

            return AttendanceSession::create([
                'student_id' => $student->id,
                'placement_id' => $placement->id,
                'clock_in' => now(),
                'rendered_minutes' => 0,
                'status' => 'active',
            ]);
        });

        if (! $result) {
            return response()->json([
                'message' => 'You already have an active attendance session. Please clock out first.',
            ], 409);
        }

        return response()->json([
            'message' => 'Clocked in successfully.',
            'session' => [
                'id' => $result->id,
                'clock_in' => $result->clock_in->format('M d, Y h:i A'),
                'clock_in_iso' => $result->clock_in->toIso8601String(),
                'status' => $result->status,
            ],
        ], 201);
    }

    /**
     * Clock out using server-generated timestamp and compute rendered minutes on backend.
     */
    public function clockOut(Request $request): JsonResponse
    {
        $student = $request->user()->studentProfile;
        if (! $student) {
            return response()->json(['message' => 'Student profile not found.'], 404);
        }

        $session = DB::transaction(function () use ($student) {
            $active = AttendanceSession::where('student_id', $student->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->latest('clock_in')
                ->first();

            if (! $active) {
                return null;
            }

            $clockOut = now();
            // Always calculate duration on the backend (minimum 1 minute for completed session).
            $minutes = max(1, (int) $active->clock_in->diffInMinutes($clockOut));

            $active->update([
                'clock_out' => $clockOut,
                'rendered_minutes' => $minutes,
                'status' => 'pending',
            ]);

            return $active->fresh();
        });

        if (! $session) {
            return response()->json([
                'message' => 'No active attendance session found to clock out.',
            ], 409);
        }

        return response()->json([
            'message' => 'Clocked out successfully. Session submitted for supervisor approval.',
            'session' => [
                'id' => $session->id,
                'clock_in' => $session->clock_in->format('M d, Y h:i A'),
                'clock_out' => $session->clock_out->format('M d, Y h:i A'),
                'rendered_minutes' => $session->rendered_minutes,
                'formatted_duration' => $session->formattedDuration(),
                'status' => $session->status,
            ],
        ]);
    }
}
