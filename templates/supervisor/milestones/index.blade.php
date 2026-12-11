@extends('layouts.app')

@section('title', $isFaculty ? 'Milestones & Evaluations' : 'Performance Evaluations')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">{{ $isFaculty ? 'Milestone & Rubric Evaluation Management' : 'Intern Performance Evaluations' }}</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            {{ $isFaculty
                ? 'Create internship milestones, grade trainee submissions, and complete weighted rubric evaluations.'
                : 'Evaluate your assigned interns using the weighted OJT competency rubric.' }}
        </p>
    </div>
@endsection

@section('content')

    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($isFaculty)
        {{-- Faculty Milestone Creation & Grading --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-1">Create Milestone</h5>
                        <p class="text-secondary small mb-3">Publish a new milestone deliverable with deadline.</p>

                        <form method="POST" action="{{ route('faculty.milestones.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="milestoneTitle" class="form-label small fw-semibold">Title *</label>
                                <input type="text" id="milestoneTitle" name="title" class="form-control" maxlength="255" required
                                       placeholder="e.g. Midterm Accomplishment Portfolio">
                            </div>
                            <div class="mb-3">
                                <label for="milestoneDesc" class="form-label small fw-semibold">Description</label>
                                <textarea id="milestoneDesc" name="description" rows="2" class="form-control" maxlength="3000"></textarea>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="milestoneDue" class="form-label small fw-semibold">Due Date *</label>
                                    <input type="date" id="milestoneDue" name="due_date" class="form-control"
                                           value="{{ now()->addWeeks(2)->toDateString() }}" required>
                                </div>
                                <div class="col-6">
                                    <label for="milestoneMax" class="form-label small fw-semibold">Max Score *</label>
                                    <input type="number" id="milestoneMax" name="max_score" class="form-control"
                                           min="1" max="1000" value="100" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-internity w-100">
                                <i class="bi bi-plus-circle me-1"></i>Create Milestone
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-1">Student Milestone Submissions</h5>
                        <p class="text-secondary small mb-3">Grade deliverables submitted by your assigned students.</p>

                        @forelse ($submissions as $sub)
                            <div class="border rounded-3 p-3 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="fw-bold">{{ $sub->milestone?->title }}</div>
                                        <small class="text-secondary">
                                            {{ $sub->student?->user?->name }} ({{ $sub->student?->student_number }})
                                            &middot; Submitted {{ $sub->submitted_at?->format('M d, Y') }}
                                        </small>
                                    </div>
                                    <span class="badge {{ $sub->status === 'graded' ? 'bg-success' : 'bg-warning text-dark' }}">
                                        {{ $sub->status === 'graded'
                                            ? number_format($sub->score, 1).' / '.number_format($sub->milestone?->max_score ?? 100, 0)
                                            : ucwords(str_replace('_', ' ', $sub->status)) }}
                                    </span>
                                </div>

                                <p class="small mb-2">{{ $sub->notes }}</p>

                                @if ($sub->file_path)
                                    <div class="small mb-2">
                                        <a href="{{ route('milestones.attachments.download', $sub) }}" class="text-internity fw-semibold">
                                            <i class="bi bi-paperclip me-1"></i>{{ $sub->original_filename }}
                                        </a>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('faculty.milestones.grade', $sub) }}" class="row g-2 align-items-center">
                                    @csrf
                                    @method('PATCH')
                                    <div class="col-6 col-md-2">
                                        <input type="number" name="score" class="form-control form-control-sm"
                                               min="0" max="{{ $sub->milestone?->max_score ?? 100 }}" step="0.5"
                                               value="{{ $sub->score }}" placeholder="Score" required>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <select name="status" class="form-select form-select-sm" required>
                                            <option value="graded" {{ $sub->status === 'graded' ? 'selected' : '' }}>Graded</option>
                                            <option value="revision_requested" {{ $sub->status === 'revision_requested' ? 'selected' : '' }}>Revision</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <input type="text" name="feedback" class="form-control form-control-sm"
                                               value="{{ $sub->feedback }}" placeholder="Written feedback...">
                                    </div>
                                    <div class="col-12 col-md-2 d-grid">
                                        <button type="submit" class="btn btn-sm btn-internity">Grade</button>
                                    </div>
                                </form>
                            </div>
                        @empty
                            <p class="text-secondary small text-center py-4 mb-0">No milestone submissions yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Weighted Rubric Performance Evaluation (Faculty & Mentor) --}}
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Submit Rubric Evaluation</h5>
                    <p class="text-secondary small mb-3">
                        Score each competency from 0 to 100. Weights total {{ $criteria->sum('weight') }}%.
                    </p>

                    <form method="POST" action="{{ route($routePrefix.'.evaluations.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="evalPlacement" class="form-label small fw-semibold">Assigned Student Placement *</label>
                            <select id="evalPlacement" name="placement_id" class="form-select" required>
                                <option value="">Select a student placement...</option>
                                @foreach ($assignedPlacements as $placement)
                                    <option value="{{ $placement->id }}">
                                        {{ $placement->student?->student_number }} — {{ $placement->student?->user?->name }}
                                        ({{ $placement->company?->company_name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @foreach ($criteria as $criterion)
                            <div class="row g-2 align-items-center mb-2">
                                <div class="col-8">
                                    <label for="crit-{{ $criterion->id }}" class="form-label small fw-semibold mb-0">
                                        {{ $criterion->name }}
                                        <span class="badge bg-warning text-dark ms-1">{{ $criterion->weight }}%</span>
                                    </label>
                                    @if ($criterion->description)
                                        <small class="text-secondary d-block">{{ $criterion->description }}</small>
                                    @endif
                                </div>
                                <div class="col-4">
                                    <input type="number" id="crit-{{ $criterion->id }}"
                                           name="scores[{{ $criterion->id }}]"
                                           class="form-control form-control-sm"
                                           min="0" max="100" step="0.5" value="85" required>
                                </div>
                            </div>
                        @endforeach

                        <div class="mt-3 mb-3">
                            <label for="evalComments" class="form-label small fw-semibold">Overall Comments</label>
                            <textarea id="evalComments" name="comments" rows="2" class="form-control" maxlength="2000"
                                      placeholder="Strengths and areas for improvement..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-internity w-100">
                            <i class="bi bi-clipboard-check me-1"></i>Save Rubric Evaluation
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Completed Evaluations</h5>
                    <p class="text-secondary small mb-3">Weighted final scores recorded by you.</p>

                    @forelse ($existingEvaluations as $eval)
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="fw-bold">{{ $eval['student']?->user?->name }}</div>
                                    <small class="text-secondary">
                                        {{ $eval['placement']?->company?->company_name }} &middot;
                                        {{ $eval['evaluated_at']?->format('M d, Y') }}
                                    </small>
                                </div>
                                <span class="badge bg-success fs-6">{{ number_format($eval['weighted_score'], 1) }}%</span>
                            </div>

                            <div class="row g-1 small text-secondary">
                                @foreach ($eval['rows'] as $row)
                                    <div class="col-6">
                                        {{ $row->criterion?->name }}: <strong>{{ number_format($row->score, 0) }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-secondary small text-center py-4 mb-0">No evaluations submitted yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
