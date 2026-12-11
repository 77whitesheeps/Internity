<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSession;
use App\Models\InternshipPlacement;
use App\Models\StudentProfile;
use App\Services\OjtProgressService;
use App\Services\StudentRiskService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Extra Credit #1: Automated PDF / CSV Reporting Engine.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly OjtProgressService $progressService,
        private readonly StudentRiskService $riskService,
    ) {}

    /**
     * Generate a downloadable PDF OJT Progress & Attendance Summary for a student.
     */
    public function studentSummaryPdf(Request $request, StudentProfile $student): Response
    {
        $user = $request->user();
        $role = $user->role?->name;

        $authorized = match ($role) {
            'administrator' => true,
            'student' => $user->studentProfile?->id === $student->id,
            'faculty_advisor', 'industry_mentor' => $student->internshipPlacements()
                ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $user->id))
                ->exists(),
            default => false,
        };

        abort_unless($authorized, 403, 'You are not authorized to export this student\'s report.');

        $student->load('user');
        $placement = $student->activePlacement();
        $progress = $this->progressService->forPlacement($placement);

        $sessions = AttendanceSession::with('approver')
            ->where('student_id', $student->id)
            ->latest('clock_in')
            ->take(50)
            ->get();

        $pdf = Pdf::loadView('reports.student-summary-pdf', [
            'student' => $student,
            'placement' => $placement,
            'progress' => $progress,
            'sessions' => $sessions,
            'generatedAt' => now(),
            'generatedBy' => $user->name,
        ])->setPaper('a4', 'portrait');

        $filename = 'internity-ojt-summary-'.preg_replace('/[^A-Za-z0-9_-]/', '_', $student->student_number).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Stream a CSV export of attendance sessions (scoped by role).
     */
    public function attendanceCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $role = $user->role?->name;
        abort_unless(in_array($role, ['administrator', 'faculty_advisor', 'industry_mentor'], true), 403);

        $sessions = AttendanceSession::with(['student.user', 'placement.company', 'approver'])
            ->when(
                $role !== 'administrator',
                fn (Builder $q) => $q->whereHas(
                    'placement.supervisorAssignments',
                    fn (Builder $sq) => $sq->where('supervisor_id', $user->id)
                )
            )
            ->latest('clock_in')
            ->get();

        return response()->streamDownload(function () use ($sessions): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Session ID',
                'Student Number',
                'Student Name',
                'Company',
                'Clock In',
                'Clock Out',
                'Rendered Minutes',
                'Rendered Hours',
                'Status',
                'Reviewed By',
                'Rejection Reason',
            ]);

            foreach ($sessions as $session) {
                fputcsv($handle, [
                    $session->id,
                    $session->student?->student_number,
                    $session->student?->user?->name,
                    $session->placement?->company?->company_name,
                    $session->clock_in?->format('Y-m-d H:i:s'),
                    $session->clock_out?->format('Y-m-d H:i:s'),
                    $session->rendered_minutes,
                    round($session->rendered_minutes / 60, 2),
                    $session->status,
                    $session->approver?->name,
                    $session->rejection_reason,
                ]);
            }

            fclose($handle);
        }, 'internity-attendance-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Stream a CSV export of OJT progress & risk classifications.
     */
    public function riskSummaryCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $role = $user->role?->name;
        abort_unless(in_array($role, ['administrator', 'faculty_advisor'], true), 403);

        $placements = InternshipPlacement::with(['student.user', 'company'])
            ->when(
                $role === 'faculty_advisor',
                fn (Builder $q) => $q->whereHas(
                    'supervisorAssignments',
                    fn (Builder $sq) => $sq->where('supervisor_id', $user->id)
                )
            )
            ->latest('start_date')
            ->get();

        return response()->streamDownload(function () use ($placements): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Student Number',
                'Student Name',
                'Program',
                'Company',
                'Placement Status',
                'Approved Hours',
                'Required Hours',
                'Completion %',
                'Risk Level',
                'Missing Weekly Reports',
                'Overdue Milestones',
                'Risk Factors',
            ]);

            foreach ($placements as $placement) {
                $risk = $this->riskService->evaluate($placement);

                fputcsv($handle, [
                    $placement->student?->student_number,
                    $placement->student?->user?->name,
                    $placement->student?->program,
                    $placement->company?->company_name,
                    $placement->status,
                    $risk['approved_hours'],
                    $placement->required_hours,
                    $risk['completion_percentage'],
                    $risk['label'],
                    $risk['missing_reports'],
                    $risk['overdue_milestones'],
                    implode('; ', $risk['reasons']),
                ]);
            }

            fclose($handle);
        }, 'internity-risk-summary-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
