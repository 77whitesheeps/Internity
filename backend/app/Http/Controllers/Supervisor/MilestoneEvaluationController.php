<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\InternshipPlacement;
use App\Models\Milestone;
use App\Models\MilestoneSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MilestoneEvaluationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isFaculty = $user->role?->name === 'faculty_advisor';
        $prefix = $isFaculty ? 'faculty' : 'mentor';

        $assignedPlacements = InternshipPlacement::with(['student.user', 'company'])
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $user->id))
            ->latest('start_date')
            ->get();

        $assignedStudentIds = $assignedPlacements->pluck('student_id')->unique();

        $milestones = Milestone::with('creator')
            ->orderBy('due_date')
            ->get();

        $submissions = MilestoneSubmission::with(['milestone', 'student.user', 'grader'])
            ->whereIn('student_id', $assignedStudentIds)
            ->latest('submitted_at')
            ->get();

        $criteria = EvaluationCriterion::where('is_active', true)->orderBy('id')->get();

        $existingEvaluations = Evaluation::with(['student.user', 'criterion', 'placement.company'])
            ->where('evaluator_id', $user->id)
            ->whereIn('placement_id', $assignedPlacements->pluck('id'))
            ->get()
            ->groupBy('placement_id')
            ->map(function ($rows) {
                $totalWeight = $rows->sum(fn ($e) => $e->criterion?->weight ?? 0);
                $weighted = $totalWeight > 0
                    ? round($rows->sum(fn ($e) => $e->score * (($e->criterion?->weight ?? 0) / $totalWeight)), 2)
                    : 0.0;

                return [
                    'placement' => $rows->first()->placement,
                    'student' => $rows->first()->student,
                    'evaluated_at' => $rows->first()->evaluated_at,
                    'weighted_score' => $weighted,
                    'rows' => $rows,
                ];
            });

        return view('supervisor.milestones.index', [
            'isFaculty' => $isFaculty,
            'routePrefix' => $prefix,
            'milestones' => $milestones,
            'submissions' => $submissions,
            'assignedPlacements' => $assignedPlacements,
            'criteria' => $criteria,
            'existingEvaluations' => $existingEvaluations,
        ]);
    }

    /**
     * Faculty Advisor creates a new internship milestone with deadline and max score.
     */
    public function storeMilestone(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'faculty_advisor', 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'due_date' => ['required', 'date'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
        ]);

        Milestone::create([
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'due_date' => $validated['due_date'],
            'max_score' => $validated['max_score'],
        ]);

        return redirect()
            ->route('faculty.milestones.index')
            ->with('status', "Milestone \"{$validated['title']}\" created.");
    }

    /**
     * Grade an assigned student's milestone submission.
     */
    public function gradeSubmission(Request $request, MilestoneSubmission $submission): RedirectResponse
    {
        $isAssigned = $submission->student
            ->internshipPlacements()
            ->whereHas('supervisorAssignments', fn (Builder $q) => $q->where('supervisor_id', $request->user()->id))
            ->exists();

        abort_unless($isAssigned, 403, 'You are not assigned to grade this student.');

        $maxScore = (float) ($submission->milestone?->max_score ?? 100);

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', "max:{$maxScore}"],
            'status' => ['required', Rule::in(['graded', 'revision_requested'])],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $submission->update([
            'score' => $validated['score'],
            'status' => $validated['status'],
            'feedback' => $validated['feedback'] ?? null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ]);

        return redirect()
            ->route('faculty.milestones.index')
            ->with('status', 'Milestone submission graded successfully.');
    }

    /**
     * Save rubric-based performance evaluation scores for an assigned placement.
     */
    public function storeEvaluation(Request $request): RedirectResponse
    {
        $user = $request->user();
        $prefix = $user->role?->name === 'faculty_advisor' ? 'faculty' : 'mentor';

        $criteria = EvaluationCriterion::where('is_active', true)->get();
        abort_if($criteria->isEmpty(), 422, 'No active evaluation criteria configured.');

        $validated = $request->validate([
            'placement_id' => ['required', 'integer', 'exists:internship_placements,id'],
            'scores' => ['required', 'array'],
            'scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);

        $placement = InternshipPlacement::findOrFail($validated['placement_id']);

        $isAssigned = $placement->supervisorAssignments()
            ->where('supervisor_id', $user->id)
            ->exists();

        abort_unless($isAssigned, 403, 'You are not assigned to evaluate this student.');

        DB::transaction(function () use ($criteria, $placement, $user, $validated): void {
            foreach ($criteria as $criterion) {
                if (! array_key_exists($criterion->id, $validated['scores'])) {
                    continue;
                }

                Evaluation::updateOrCreate(
                    [
                        'placement_id' => $placement->id,
                        'evaluator_id' => $user->id,
                        'criterion_id' => $criterion->id,
                    ],
                    [
                        'student_id' => $placement->student_id,
                        'score' => $validated['scores'][$criterion->id],
                        'comments' => $validated['comments'] ?? null,
                        'evaluated_at' => now(),
                    ]
                );
            }
        });

        return redirect()
            ->route("{$prefix}.milestones.index")
            ->with('status', 'Rubric evaluation saved successfully.');
    }
}
