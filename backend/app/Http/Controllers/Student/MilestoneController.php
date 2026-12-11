<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\Milestone;
use App\Models\MilestoneSubmission;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MilestoneController extends Controller
{
    public function __construct(
        private readonly PrivateDocumentService $documentService,
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $placement = $student->activePlacement();
        $milestones = Milestone::with('creator')->orderBy('due_date')->get();

        $submissions = MilestoneSubmission::with('grader')
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('milestone_id');

        $criteria = EvaluationCriterion::where('is_active', true)->orderBy('id')->get();
        $evaluations = Evaluation::with(['criterion', 'evaluator.role'])
            ->where('student_id', $student->id)
            ->latest('evaluated_at')
            ->get()
            ->groupBy('evaluator_id');

        $evaluationSummaries = $evaluations->map(function ($rows) {
            $totalWeight = $rows->sum(fn ($e) => $e->criterion?->weight ?? 0);
            $weightedScore = $totalWeight > 0
                ? round($rows->sum(fn ($e) => $e->score * (($e->criterion?->weight ?? 0) / $totalWeight)), 2)
                : 0.0;

            return [
                'evaluator' => $rows->first()->evaluator,
                'evaluated_at' => $rows->first()->evaluated_at,
                'weighted_score' => $weightedScore,
                'rows' => $rows,
            ];
        });

        return view('student.milestones.index', [
            'student' => $student,
            'placement' => $placement,
            'milestones' => $milestones,
            'submissions' => $submissions,
            'criteria' => $criteria,
            'evaluationSummaries' => $evaluationSummaries,
        ]);
    }

    public function submit(Request $request, Milestone $milestone): RedirectResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $maxKb = (int) env('UPLOAD_MAX_KB', 5120);

        $validated = $request->validate([
            'notes' => ['required', 'string', 'min:5', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', "max:{$maxKb}"],
        ]);

        $existing = MilestoneSubmission::where('milestone_id', $milestone->id)
            ->where('student_id', $student->id)
            ->first();

        $fileData = [
            'file_path' => $existing?->file_path,
            'original_filename' => $existing?->original_filename,
        ];

        if ($request->hasFile('attachment')) {
            $oldPath = $existing?->file_path;
            $stored = $this->documentService->storePdf($request->file('attachment'), "milestones/{$student->id}");
            $fileData = [
                'file_path' => $stored['file_path'],
                'original_filename' => $stored['original_filename'],
            ];
            $this->documentService->deleteIfExists($oldPath);
        }

        MilestoneSubmission::updateOrCreate(
            [
                'milestone_id' => $milestone->id,
                'student_id' => $student->id,
            ],
            [
                'placement_id' => $student->activePlacement()?->id,
                'notes' => $validated['notes'],
                'file_path' => $fileData['file_path'],
                'original_filename' => $fileData['original_filename'],
                'status' => 'submitted',
                'submitted_at' => now(),
            ]
        );

        return redirect()
            ->route('student.milestones.index')
            ->with('status', "Submission saved for milestone \"{$milestone->title}\".");
    }

    public function downloadAttachment(Request $request, MilestoneSubmission $submission): StreamedResponse
    {
        abort_unless($submission->file_path, 404, 'No attachment on this submission.');

        $user = $request->user();
        $role = $user->role?->name;

        $authorized = match ($role) {
            'administrator' => true,
            'student' => $user->studentProfile?->id === $submission->student_id,
            'faculty_advisor', 'industry_mentor' => $submission->student
                ->internshipPlacements()
                ->whereHas('supervisorAssignments', fn ($q) => $q->where('supervisor_id', $user->id))
                ->exists(),
            default => false,
        };

        abort_unless($authorized, 403, 'Unauthorized to download this file.');

        return $this->documentService->download(
            $submission->file_path,
            $submission->original_filename ?: 'milestone-submission.pdf',
            $request->boolean('preview')
        );
    }
}
