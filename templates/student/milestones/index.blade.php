@extends('layouts.app')

@section('title', 'Milestones & Evaluations')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Milestones &amp; Evaluation Viewer</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Track internship milestones, submit deliverables, and view your rubric-weighted performance evaluations.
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

    <div class="row g-4">
        {{-- Milestones & Submissions --}}
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Internship Milestones</h5>
                    <p class="text-secondary small mb-4">Submit notes and optional PDF deliverables before each deadline.</p>

                    @forelse ($milestones as $milestone)
                        @php
                            $submission = $submissions->get($milestone->id);
                            $isOverdue = ! $submission && $milestone->due_date && $milestone->due_date->isPast();
                        @endphp

                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <h6 class="fw-bold mb-0">{{ $milestone->title }}</h6>
                                    <small class="text-secondary">
                                        Due {{ $milestone->due_date?->format('M d, Y') }} &middot;
                                        Max Score: {{ number_format($milestone->max_score, 0) }}
                                    </small>
                                </div>

                                @if ($submission)
                                    <span class="badge {{ $submission->status === 'graded' ? 'bg-success' : ($submission->status === 'revision_requested' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                        {{ $submission->status === 'graded'
                                            ? 'Graded: '.number_format($submission->score, 1).' / '.number_format($milestone->max_score, 0)
                                            : ucwords(str_replace('_', ' ', $submission->status)) }}
                                    </span>
                                @elseif ($isOverdue)
                                    <span class="badge bg-danger">Overdue</span>
                                @else
                                    <span class="badge bg-secondary">Not Submitted</span>
                                @endif
                            </div>

                            @if ($milestone->description)
                                <p class="small text-secondary mb-2">{{ $milestone->description }}</p>
                            @endif

                            @if ($submission?->feedback)
                                <div class="alert alert-info py-2 px-3 small mb-2">
                                    <strong>Faculty Feedback:</strong> {{ $submission->feedback }}
                                </div>
                            @endif

                            @if ($submission?->file_path)
                                <div class="mb-2 small">
                                    <a href="{{ route('milestones.attachments.download', $submission) }}" class="text-internity fw-semibold">
                                        <i class="bi bi-paperclip me-1"></i>{{ $submission->original_filename }}
                                    </a>
                                </div>
                            @endif

                            @if (! $submission || $submission->status !== 'graded')
                                <form method="POST" action="{{ route('student.milestones.submit', $milestone) }}"
                                      enctype="multipart/form-data" class="mt-2">
                                    @csrf
                                    <div class="mb-2">
                                        <textarea name="notes" rows="2" class="form-control form-control-sm"
                                                  placeholder="Submission notes / deliverable summary..."
                                                  minlength="5" required>{{ $submission?->notes }}</textarea>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <input type="file" name="attachment" class="form-control form-control-sm flex-grow-1"
                                               accept="application/pdf,.pdf" data-pdf-validate data-max-bytes="5242880">
                                        <button type="submit" class="btn btn-sm btn-internity">
                                            {{ $submission ? 'Update Submission' : 'Submit Milestone' }}
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-flag fs-1 d-block mb-2"></i>
                            No milestones have been posted yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Rubric Performance Evaluations --}}
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Performance Evaluations</h5>
                    <p class="text-secondary small mb-4">Weighted rubric scores from your Faculty Advisor and Industry Mentor.</p>

                    @forelse ($evaluationSummaries as $summary)
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="fw-bold">{{ $summary['evaluator']?->name }}</div>
                                    <small class="text-secondary">
                                        {{ ucwords(str_replace('_', ' ', $summary['evaluator']?->role?->name ?? '')) }}
                                        &middot; {{ $summary['evaluated_at']?->format('M d, Y') }}
                                    </small>
                                </div>
                                <span class="badge bg-success fs-6">
                                    {{ number_format($summary['weighted_score'], 1) }}%
                                </span>
                            </div>

                            <ul class="list-unstyled small mb-0">
                                @foreach ($summary['rows'] as $row)
                                    <li class="d-flex justify-content-between py-1 border-top">
                                        <span>{{ $row->criterion?->name }} ({{ $row->criterion?->weight }}%)</span>
                                        <strong>{{ number_format($row->score, 1) }}</strong>
                                    </li>
                                @endforeach
                            </ul>

                            @if ($summary['rows']->first()?->comments)
                                <div class="mt-2 pt-2 border-top small text-secondary">
                                    <strong>Comments:</strong> {{ $summary['rows']->first()->comments }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-clipboard-check fs-1 d-block mb-2"></i>
                            No performance evaluations recorded yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
