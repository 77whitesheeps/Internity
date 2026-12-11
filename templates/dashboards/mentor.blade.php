@extends('layouts.app')

@section('title', 'Industry Mentor Dashboard')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Industry Mentor Dashboard</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Welcome back, {{ auth()->user()->name }}. Review intern attendance, logs, weekly reports, and evaluations.
        </p>
    </div>
@endsection

@section('content')

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">My Interns</span>
                        <span class="kpi-icon-pill"><i class="bi bi-people-fill"></i></span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($counts['assignedInterns'] ?? 0) }}</h3>
                    <small class="text-secondary">Assigned under your mentorship</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Active Interns</span>
                        <span class="kpi-icon-pill pill-success"><i class="bi bi-briefcase-fill"></i></span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($counts['activeInterns'] ?? 0) }}</h3>
                    <small class="text-secondary">Currently undergoing OJT</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Pending Reviews</span>
                        <span class="kpi-icon-pill"><i class="bi bi-clipboard-check-fill"></i></span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($counts['pendingReviews'] ?? 0) }}</h3>
                    <small class="text-secondary">
                        {{ $counts['pendingAttendance'] ?? 0 }} att &middot; {{ $counts['pendingLogs'] ?? 0 }} logs &middot; {{ $counts['pendingReports'] ?? 0 }} reports
                    </small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Pending Evaluations</span>
                        <span class="kpi-icon-pill pill-info"><i class="bi bi-star-fill"></i></span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($counts['pendingEvaluations'] ?? 0) }}</h3>
                    <small class="text-secondary">Interns awaiting rubric score</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-0">Intern Approved Hours (Weekly)</h5>
                    <small class="text-secondary d-block mb-3">Last 6 weeks across your assigned interns</small>
                    <div class="chart-container">
                        <canvas id="dashboardWeeklyHoursChart" data-url="{{ route('api.dashboard.charts') }}"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-0">Intern Risk Overview</h5>
                    <small class="text-secondary d-block mb-3">Automated schedule &amp; submission status</small>
                    <div class="chart-container">
                        <canvas id="dashboardSecondaryChart" data-url="{{ route('api.dashboard.charts') }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- My Interns & Quick Review Links --}}
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">My Interns</h5>
                        <a href="{{ route('mentor.interns.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>

                    @forelse ($recentInterns ?? [] as $item)
                        @php($placement = $item['placement'])
                        @php($progress = $item['progress'])
                        <div class="d-flex flex-wrap align-items-center justify-content-between py-2 border-bottom gap-2">
                            <div>
                                <div class="fw-semibold">{{ $placement->student?->user?->name }}</div>
                                <small class="text-secondary">
                                    {{ $placement->student?->student_number }} &middot;
                                    {{ number_format($progress['approved_hours'], 1) }}/{{ number_format($progress['required_hours'], 0) }} hrs
                                    ({{ number_format($progress['percentage'], 0) }}%)
                                </small>
                            </div>
                            <a href="{{ route('mentor.interns.show', $placement->student) }}" class="btn btn-sm btn-outline-secondary">Inspect</a>
                        </div>
                    @empty
                        <p class="text-secondary small text-center py-4 mb-0">No interns assigned yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Review Queues</h5>
                    <div class="d-grid gap-2">
                        <a href="{{ route('mentor.attendance.index', ['status' => 'pending']) }}" class="btn btn-outline-secondary d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-clock-history me-2"></i>Attendance Approvals</span>
                            <span class="badge bg-warning text-dark">{{ $counts['pendingAttendance'] ?? 0 }}</span>
                        </a>
                        <a href="{{ route('mentor.logs.index', ['status' => 'submitted']) }}" class="btn btn-outline-secondary d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-journal-text me-2"></i>Daily Log Reviews</span>
                            <span class="badge bg-warning text-dark">{{ $counts['pendingLogs'] ?? 0 }}</span>
                        </a>
                        <a href="{{ route('mentor.reports.index', ['status' => 'submitted']) }}" class="btn btn-outline-secondary d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-file-earmark-pdf me-2"></i>Weekly Report Reviews</span>
                            <span class="badge bg-warning text-dark">{{ $counts['pendingReports'] ?? 0 }}</span>
                        </a>
                        <a href="{{ route('mentor.milestones.index') }}" class="btn btn-internity">
                            <i class="bi bi-clipboard-check me-2"></i>Submit Performance Evaluation
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
