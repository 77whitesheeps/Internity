@extends('layouts.app')

@section('title', 'Attendance & Time Tracking')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Attendance &amp; Time Tracking</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Clock in and clock out with server-verified timestamps. Only approved sessions count toward OJT hours.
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

    {{-- Live Clock-In / Clock-Out Panel --}}
    <div class="card hero-clock-card shadow-sm mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="small text-warning fw-semibold text-uppercase mb-1">
                    {{ $activeSession ? 'Currently Clocked In' : 'Shift Status: Off Duty' }}
                </div>
                @if ($activeSession)
                    <div class="h3 fw-bold font-monospace mb-1"
                         id="liveSessionTimer"
                         data-clock-in="{{ $activeSession->clock_in->toIso8601String() }}">00:00:00</div>
                    <small class="text-secondary">
                        Started {{ $activeSession->clock_in->format('M d, Y h:i A') }}
                    </small>
                @else
                    <div class="h4 fw-bold mb-1">
                        {{ number_format($progress['approved_hours'], 1) }} / {{ number_format($progress['required_hours'], 0) }} Approved Hours
                    </div>
                    <small class="text-secondary">
                        {{ number_format($progress['pending_hours'], 1) }} hrs awaiting supervisor approval
                    </small>
                @endif
            </div>

            <div class="d-flex gap-2">
                @if ($activeSession)
                    <button type="button"
                            class="btn btn-danger px-4 py-2 fw-semibold"
                            id="clockOutBtn"
                            data-url="{{ route('student.attendance.clock-out') }}">
                        <i class="bi bi-stop-circle me-2"></i>Clock Out
                    </button>
                @elseif ($placement && $placement->status === 'active')
                    <button type="button"
                            class="btn btn-internity px-4 py-2"
                            id="clockInBtn"
                            data-url="{{ route('student.attendance.clock-in') }}">
                        <i class="bi bi-play-circle-fill me-2"></i>Clock In
                    </button>
                @else
                    <span class="badge bg-warning text-dark p-2">Active placement required to clock in</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">Attendance Session History</h5>

        <form method="GET" action="{{ route('student.attendance.index') }}" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt }}" {{ $status === $opt ? 'selected' : '' }}>{{ ucfirst($opt) }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- History Table --}}
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Clock In</th>
                            <th>Clock Out</th>
                            <th>Rendered Duration</th>
                            <th>Status</th>
                            <th class="pe-4">Reviewer / Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sessions as $session)
                            <tr>
                                <td class="ps-4 fw-semibold text-nowrap">{{ $session->clock_in?->format('M d, Y') }}</td>
                                <td class="text-nowrap">{{ $session->clock_in?->format('h:i A') }}</td>
                                <td class="text-nowrap">{{ $session->clock_out?->format('h:i A') ?? 'In progress' }}</td>
                                <td class="font-monospace">{{ $session->status === 'active' ? 'Running...' : $session->formattedDuration() }}</td>
                                <td>
                                    <span class="badge {{ $badgeMap[$session->status] ?? 'bg-secondary' }}">
                                        {{ ucfirst($session->status) }}
                                    </span>
                                </td>
                                <td class="pe-4 small">
                                    @if ($session->status === 'rejected' && $session->rejection_reason)
                                        <span class="text-danger">{{ $session->rejection_reason }}</span>
                                    @elseif ($session->approver)
                                        <span class="text-secondary">{{ $session->approver->name }}</span>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-secondary">
                                    <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
                                    No attendance sessions recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
