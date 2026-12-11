<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\WeeklyReport;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WeeklyReportController extends Controller
{
    public function __construct(
        private readonly PrivateDocumentService $documentService,
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $placement = $student->activePlacement();
        $reports = WeeklyReport::with('reviewer')
            ->where('student_id', $student->id)
            ->orderByDesc('week_number')
            ->get();

        $nextWeek = ($reports->max('week_number') ?? 0) + 1;

        return view('student.reports.index', [
            'student' => $student,
            'placement' => $placement,
            'reports' => $reports,
            'nextWeek' => $nextWeek,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $placement = $student->activePlacement();
        if (! $placement) {
            return back()->withErrors(['report_file' => 'You need an internship placement before uploading weekly reports.']);
        }

        $maxKb = (int) env('UPLOAD_MAX_KB', 5120);

        $validated = $request->validate([
            'week_number' => [
                'required',
                'integer',
                'min:1',
                'max:52',
                Rule::unique('weekly_reports', 'week_number')->where('placement_id', $placement->id),
            ],
            'reporting_period_start' => ['required', 'date'],
            'reporting_period_end' => ['required', 'date', 'after_or_equal:reporting_period_start'],
            'report_file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', "max:{$maxKb}"],
        ], [
            'week_number.unique' => 'You already submitted a report for this week number.',
            'report_file.mimes' => 'Weekly reports must be uploaded as a PDF file.',
            'report_file.mimetypes' => 'Invalid file content: only genuine PDF documents are accepted.',
        ]);

        $stored = $this->documentService->storePdf($request->file('report_file'), "weekly_reports/{$student->id}");

        WeeklyReport::create([
            'student_id' => $student->id,
            'placement_id' => $placement->id,
            'week_number' => $validated['week_number'],
            'reporting_period_start' => $validated['reporting_period_start'],
            'reporting_period_end' => $validated['reporting_period_end'],
            'file_path' => $stored['file_path'],
            'original_filename' => $stored['original_filename'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        return redirect()
            ->route('student.reports.index')
            ->with('status', "Week {$validated['week_number']} report uploaded successfully.");
    }

    public function replace(Request $request, WeeklyReport $report): RedirectResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student && $report->student_id === $student->id, 403, 'Unauthorized.');
        abort_unless($report->isReplaceableByStudent(), 403, 'This report can only be replaced when revision is requested or rejected.');

        $maxKb = (int) env('UPLOAD_MAX_KB', 5120);

        $request->validate([
            'report_file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', "max:{$maxKb}"],
        ]);

        $oldPath = $report->file_path;
        $stored = $this->documentService->storePdf($request->file('report_file'), "weekly_reports/{$student->id}");

        $report->update([
            'file_path' => $stored['file_path'],
            'original_filename' => $stored['original_filename'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->documentService->deleteIfExists($oldPath);

        return redirect()
            ->route('student.reports.index')
            ->with('status', "Week {$report->week_number} report replaced and resubmitted.");
    }

    /**
     * Shared authorized PDF download/preview for student owner, assigned supervisors, and admins.
     */
    public function download(Request $request, WeeklyReport $report): StreamedResponse
    {
        $user = $request->user();
        $role = $user->role?->name;

        $authorized = match ($role) {
            'administrator' => true,
            'student' => $user->studentProfile?->id === $report->student_id,
            'faculty_advisor', 'industry_mentor' => $report->placement()
                ->whereHas('supervisorAssignments', fn ($q) => $q->where('supervisor_id', $user->id))
                ->exists(),
            default => false,
        };

        abort_unless($authorized, 403, 'You are not authorized to access this weekly report.');

        $inline = $request->boolean('preview');

        return $this->documentService->download($report->file_path, $report->original_filename, $inline);
    }
}
