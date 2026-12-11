@extends('layouts.app')

@section('title', 'Daily Log Reviews')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Daily Accomplishment Log Reviews</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Filter trainee logs via AJAX, inspect accomplishments in detail, and approve or request revisions.
        </p>
    </div>
@endsection

@section('content')

    @php
        $badgeMap = [
            'submitted' => 'bg-warning text-dark',
            'under_review' => 'bg-info text-dark',
            'approved' => 'bg-success',
            'revision_requested' => 'bg-danger',
        ];
    @endphp

    <div class="mb-3">
        <h5 class="fw-bold mb-0">Submitted Daily Logs</h5>
        <small class="text-secondary">
            Showing <span id="dailyLogCount" class="fw-semibold">{{ $logs->count() }}</span> logs.
        </small>
    </div>

    {{-- AJAX Filter Bar --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body p-3">
            <form id="dailyLogFilterForm"
                  data-search-url="{{ route($routePrefix.'.logs.search') }}"
                  class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="logFilterStudent" class="form-label small fw-semibold">Student</label>
                    <select id="logFilterStudent" name="student_id" class="form-select">
                        <option value="">All Assigned Students</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" {{ $studentId === $student->id ? 'selected' : '' }}>
                                {{ $student->student_number }} — {{ $student->user?->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <label for="logFilterStatus" class="form-label small fw-semibold">Status</label>
                    <select id="logFilterStatus" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $opt)
                            <option value="{{ $opt }}" {{ $status === $opt ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $opt)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <label for="logFilterDate" class="form-label small fw-semibold">Date</label>
                    <input type="date" id="logFilterDate" name="date" class="form-control" value="{{ $date }}">
                </div>

                <div class="col-12 col-md-2 d-grid">
                    <button type="button" id="logFilterReset" class="btn btn-outline-secondary">Reset</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Logs Table --}}
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Date</th>
                            <th>Tasks Summary</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody id="dailyLogsTableBody">
                        @forelse ($logs as $log)
                            <tr data-log-row="{{ $log->id }}">
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $log->student?->user?->name }}</div>
                                    <small class="text-secondary font-monospace">{{ $log->student?->student_number }}</small>
                                </td>
                                <td class="text-nowrap">{{ $log->log_date?->format('M d, Y') }}</td>
                                <td>
                                    <div class="small">{{ Str::limit($log->tasks_completed, 90) }}</div>
                                    @if ($log->feedback)
                                        <small class="text-info d-block mt-1">Feedback: {{ Str::limit($log->feedback, 70) }}</small>
                                    @endif
                                </td>
                                <td class="log-status-cell">
                                    <span class="badge {{ $badgeMap[$log->status] ?? 'bg-secondary' }}">
                                        {{ ucwords(str_replace('_', ' ', $log->status)) }}
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary btn-review-log"
                                            data-bs-toggle="modal"
                                            data-bs-target="#dailyLogReviewModal"
                                            data-log-id="{{ $log->id }}"
                                            data-url="{{ route($routePrefix.'.logs.review', $log) }}"
                                            data-student="{{ $log->student?->user?->name }}"
                                            data-date="{{ $log->log_date?->format('M d, Y') }}"
                                            data-tasks="{{ $log->tasks_completed }}"
                                            data-challenges="{{ $log->challenges ?? '' }}"
                                            data-learnings="{{ $log->learnings ?? '' }}"
                                            data-feedback="{{ $log->feedback ?? '' }}">
                                        <i class="bi bi-journal-check me-1"></i>Review
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    <i class="bi bi-journal-text fs-1 d-block mb-2"></i>
                                    No daily logs submitted yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Review Modal --}}
    <div class="modal fade" id="dailyLogReviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="dailyLogReviewForm">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Daily Log Review</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="small text-secondary fw-semibold mb-3" id="modalLogMeta"></div>

                        <div class="mb-3">
                            <div class="small fw-bold text-uppercase text-secondary">Tasks Completed</div>
                            <p class="small mb-0 mt-1" id="modalLogTasks"></p>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <div class="small fw-bold text-uppercase text-secondary">Challenges</div>
                                <p class="small mb-0 mt-1" id="modalLogChallenges"></p>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="small fw-bold text-uppercase text-secondary">Learnings</div>
                                <p class="small mb-0 mt-1" id="modalLogLearnings"></p>
                            </div>
                        </div>

                        <hr>

                        <label for="modalLogFeedback" class="form-label small fw-semibold">Supervisor Feedback</label>
                        <textarea id="modalLogFeedback" rows="3" class="form-control" maxlength="2000"
                                  placeholder="Optional comments for approval, required when requesting revisions..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-outline-danger" data-review-status="revision_requested">
                            Request Revision
                        </button>
                        <button type="button" class="btn btn-success" data-review-status="approved">
                            <i class="bi bi-check-lg me-1"></i>Approve Log
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection
