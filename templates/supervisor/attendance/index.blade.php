@extends('layouts.app')

@section('title', 'Attendance Approvals')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Attendance Review &amp; Approval</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Review clock-in/clock-out timestamps and approve or reject rendered OJT hours for your assigned trainees.
        </p>
    </div>
@endsection

@section('content')

    @php
        $badgeMap = [
            'active' => 'bg-info text-dark',
            'pending' => 'bg-warning text-dark',
            'approved' => 'bg-success',
            'rejected' => 'bg-danger',
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h5 class="fw-bold mb-0">Submitted Attendance Sessions</h5>
            <small class="text-secondary">{{ $sessions->count() }} {{ Str::plural('session', $sessions->count()) }} listed.</small>
        </div>

        <a href="{{ route('reports.attendance.csv') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-filetype-csv me-1"></i>Export CSV
        </a>
    </div>

    {{-- Filters --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route($routePrefix.'.attendance.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                    <label for="attStudent" class="form-label small fw-semibold">Student</label>
                    <select id="attStudent" name="student_id" class="form-select">
                        <option value="">All Assigned Students</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" {{ $studentId === $student->id ? 'selected' : '' }}>
                                {{ $student->student_number }} — {{ $student->user?->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label for="attStatus" class="form-label small fw-semibold">Status</label>
                    <select id="attStatus" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $opt)
                            <option value="{{ $opt }}" {{ $status === $opt ? 'selected' : '' }}>{{ ucfirst($opt) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-3 d-grid">
                    <button type="submit" class="btn btn-internity">Apply Filter</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Sessions Table --}}
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Date</th>
                            <th>Clock In / Out</th>
                            <th>Rendered</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sessions as $session)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $session->student?->user?->name }}</div>
                                    <small class="text-secondary font-monospace">{{ $session->student?->student_number }}</small>
                                </td>
                                <td class="text-nowrap">{{ $session->clock_in?->format('M d, Y') }}</td>
                                <td class="small text-nowrap">
                                    <div>In: {{ $session->clock_in?->format('h:i A') }}</div>
                                    <div>Out: {{ $session->clock_out?->format('h:i A') ?? 'Active' }}</div>
                                </td>
                                <td class="font-monospace fw-semibold">
                                    {{ $session->status === 'active' ? 'Running' : $session->formattedDuration() }}
                                </td>
                                <td class="session-status-cell">
                                    <span class="badge {{ $badgeMap[$session->status] ?? 'bg-secondary' }}">
                                        {{ ucfirst($session->status) }}
                                    </span>
                                    @if ($session->status === 'rejected' && $session->rejection_reason)
                                        <div class="small text-danger mt-1">{{ $session->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="text-end pe-4 session-actions-cell text-nowrap">
                                    @if ($session->status === 'pending')
                                        <button type="button"
                                                class="btn btn-sm btn-success btn-approve-session"
                                                data-url="{{ route($routePrefix.'.attendance.approve', $session) }}">
                                            <i class="bi bi-check-lg me-1"></i>Approve
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger btn-open-reject-modal"
                                                data-bs-toggle="modal"
                                                data-bs-target="#rejectSessionModal"
                                                data-url="{{ route($routePrefix.'.attendance.reject', $session) }}"
                                                data-summary="{{ $session->student?->user?->name }} — {{ $session->clock_in?->format('M d, Y') }} ({{ $session->formattedDuration() }})">
                                            Reject
                                        </button>
                                    @elseif ($session->approver)
                                        <small class="text-secondary">
                                            {{ ucfirst($session->status) }} by {{ $session->approver->name }}
                                        </small>
                                    @else
                                        <small class="text-secondary">In progress</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-secondary">
                                    <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
                                    No attendance sessions found for the current filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Reject Reason Modal --}}
    <div class="modal fade" id="rejectSessionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="rejectSessionForm">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Reject Attendance Session</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-secondary mb-3" id="rejectSessionSummary"></p>
                        <label for="rejectSessionReason" class="form-label small fw-semibold">Rejection Reason *</label>
                        <textarea id="rejectSessionReason" rows="3" class="form-control" minlength="5" maxlength="1000"
                                  required placeholder="Explain why these hours cannot be approved..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection
