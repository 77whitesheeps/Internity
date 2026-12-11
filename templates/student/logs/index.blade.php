@extends('layouts.app')

@section('title', 'Daily Accomplishment Logs')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Daily Accomplishment Logs</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Document your daily tasks, challenges, and key learnings for supervisor review.
        </p>
    </div>
@endsection

@section('content')

    @php
        $badgeMap = [
            'draft' => 'bg-secondary',
            'submitted' => 'bg-warning text-dark',
            'under_review' => 'bg-info text-dark',
            'approved' => 'bg-success',
            'revision_requested' => 'bg-danger',
        ];
    @endphp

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
        {{-- New Daily Log Form --}}
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Submit Daily Log</h5>
                    <p class="text-secondary small mb-3">Save as draft or submit directly for review.</p>

                    <form method="POST" action="{{ route('student.logs.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="logDate" class="form-label small fw-semibold">Log Date</label>
                            <input type="date" id="logDate" name="log_date" class="form-control"
                                   max="{{ now()->toDateString() }}"
                                   value="{{ old('log_date', now()->toDateString()) }}" required>
                        </div>

                        <div class="mb-3">
                            <label for="tasksCompleted" class="form-label small fw-semibold">Tasks Completed *</label>
                            <textarea id="tasksCompleted" name="tasks_completed" rows="4" class="form-control"
                                      minlength="10" maxlength="5000" required
                                      placeholder="Describe the tasks you accomplished today...">{{ old('tasks_completed') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label for="logChallenges" class="form-label small fw-semibold">Challenges Encountered</label>
                            <textarea id="logChallenges" name="challenges" rows="2" class="form-control"
                                      maxlength="3000"
                                      placeholder="Any blockers or difficulties faced...">{{ old('challenges') }}</textarea>
                        </div>

                        <div class="mb-4">
                            <label for="logLearnings" class="form-label small fw-semibold">Skills / Lessons Learned</label>
                            <textarea id="logLearnings" name="learnings" rows="2" class="form-control"
                                      maxlength="3000"
                                      placeholder="Key takeaways from today's work...">{{ old('learnings') }}</textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" name="submit_action" value="submit" class="btn btn-internity flex-grow-1">
                                <i class="bi bi-send me-1"></i>Submit Log
                            </button>
                            <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">
                                Save Draft
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Submitted Logs History --}}
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">My Daily Logs</h5>
                    <p class="text-secondary small mb-4">Logs in <strong>Draft</strong> or <strong>Revision Requested</strong> remain editable.</p>

                    @forelse ($logs as $log)
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold">{{ $log->log_date?->format('F d, Y') }}</span>
                                <span class="badge {{ $badgeMap[$log->status] ?? 'bg-secondary' }}">
                                    {{ ucwords(str_replace('_', ' ', $log->status)) }}
                                </span>
                            </div>

                            <p class="small mb-2">{{ $log->tasks_completed }}</p>

                            @if ($log->challenges)
                                <div class="small text-secondary mb-1"><strong>Challenges:</strong> {{ $log->challenges }}</div>
                            @endif
                            @if ($log->learnings)
                                <div class="small text-secondary mb-2"><strong>Learnings:</strong> {{ $log->learnings }}</div>
                            @endif

                            @if ($log->feedback)
                                <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <strong>Supervisor Feedback ({{ $log->reviewer?->name ?? 'Supervisor' }}):</strong>
                                    {{ $log->feedback }}
                                </div>
                            @endif

                            @if ($log->isEditableByStudent())
                                <details class="mt-2">
                                    <summary class="small fw-semibold text-internity" style="cursor: pointer;">
                                        Edit / Resubmit Log
                                    </summary>
                                    <form method="POST" action="{{ route('student.logs.update', $log) }}" class="mt-3">
                                        @csrf
                                        @method('PUT')
                                        <div class="mb-2">
                                            <textarea name="tasks_completed" rows="3" class="form-control form-control-sm"
                                                      minlength="10" required>{{ $log->tasks_completed }}</textarea>
                                        </div>
                                        <div class="mb-2">
                                            <input type="text" name="challenges" class="form-control form-control-sm"
                                                   value="{{ $log->challenges }}" placeholder="Challenges">
                                        </div>
                                        <div class="mb-2">
                                            <input type="text" name="learnings" class="form-control form-control-sm"
                                                   value="{{ $log->learnings }}" placeholder="Learnings">
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="submit" name="submit_action" value="submit" class="btn btn-sm btn-internity">
                                                Submit for Review
                                            </button>
                                            <button type="submit" name="submit_action" value="draft" class="btn btn-sm btn-outline-secondary">
                                                Save Draft
                                            </button>
                                        </div>
                                    </form>

                                    @if ($log->status === 'draft')
                                        <form method="POST" action="{{ route('student.logs.destroy', $log) }}" class="mt-2">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete Draft</button>
                                        </form>
                                    @endif
                                </details>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-journal-text fs-1 d-block mb-2"></i>
                            No daily logs submitted yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
