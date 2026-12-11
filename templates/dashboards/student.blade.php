@extends('layouts.app')

@section('title', 'Student Dashboard')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Student Dashboard</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Welcome back, {{ auth()->user()->name }}. Track your OJT hours, logs, reports, and milestones.
        </p>
    </div>
@endsection

@section('content')

    {{-- Hero Clock-In / Progress Banner --}}
    <div class="card hero-clock-card shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-4">
                <div class="col-12 col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        @if ($activeSession)
                            <span class="status-pulse"></span>
                            <span class="small fw-semibold text-warning text-uppercase">Active OJT Session</span>
                        @else
                            <i class="bi bi-briefcase-fill text-warning"></i>
                            <span class="small fw-semibold text-warning text-uppercase">
                                {{ $placement?->company?->company_name ?? 'No Active Placement Yet' }}
                            </span>
                        @endif
                    </div>

                    <h2 class="fw-bold mb-2">
                        {{ number_format($progress['percentage'], 1) }}% OJT Completed
                    </h2>

                    <div class="progress bg-white bg-opacity-10 mb-3" style="height: 10px;">
                        <div class="progress-bar bg-warning"
                             role="progressbar"
                             style="width: {{ $progress['percentage'] }}%"
                             aria-valuenow="{{ $progress['percentage'] }}"
                             aria-valuemin="0"
                             aria-valuemax="100"></div>
                    </div>

                    <div class="d-flex flex-wrap gap-4 small">
                        <div>
                            <span class="text-secondary d-block">Approved Hours</span>
                            <strong class="fs-5">{{ number_format($progress['approved_hours'], 1) }} hrs</strong>
                        </div>
                        <div>
                            <span class="text-secondary d-block">Required Hours</span>
                            <strong class="fs-5">{{ number_format($progress['required_hours'], 0) }} hrs</strong>
                        </div>
                        <div>
                            <span class="text-secondary d-block">Remaining</span>
                            <strong class="fs-5">{{ number_format($progress['remaining_hours'], 1) }} hrs</strong>
                        </div>
                        <div>
                            <span class="text-secondary d-block">Pending Approval</span>
                            <strong class="fs-5 text-warning">{{ number_format($progress['pending_hours'], 1) }} hrs</strong>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5 text-lg-end">
                    @if ($activeSession)
                        <div class="mb-2 small text-secondary">
                            Clocked in at {{ $activeSession->clock_in->format('h:i A') }}
                        </div>
                        <div class="display-6 fw-bold font-monospace text-warning mb-3"
                             id="liveSessionTimer"
                             data-clock-in="{{ $activeSession->clock_in->toIso8601String() }}">00:00:00</div>
                        <button type="button"
                                class="btn btn-danger px-4 py-2 fw-semibold"
                                id="clockOutBtn"
                                data-url="{{ route('student.attendance.clock-out') }}">
                            <i class="bi bi-stop-circle me-2"></i>Clock Out Now
                        </button>
                    @elseif ($placement && $placement->status === 'active')
                        <p class="small text-secondary mb-3">
                            Ready to start today's training shift? Your timestamp is securely recorded on the server.
                        </p>
                        <button type="button"
                                class="btn btn-internity px-4 py-2"
                                id="clockInBtn"
                                data-url="{{ route('student.attendance.clock-in') }}">
                            <i class="bi bi-play-circle-fill me-2"></i>Clock In Now
                        </button>
                    @else
                        <div class="alert alert-warning text-start small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Clock-in unlocks once your Faculty Advisor activates your internship placement.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- KPI Stat Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Placement Status</span>
                        <span class="kpi-icon-pill"><i class="bi bi-briefcase-fill"></i></span>
                    </div>
                    <h4 class="fw-bold mb-1">{{ ucfirst($placement?->status ?? 'Not Started') }}</h4>
                    <small class="text-secondary">{{ $placement?->company?->company_name ?? 'Awaiting assignment' }}</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Weekly Reports</span>
                        <span class="kpi-icon-pill pill-info"><i class="bi bi-file-earmark-pdf-fill"></i></span>
                    </div>
                    <h4 class="fw-bold mb-1">{{ $progress['approved_reports'] }} / {{ $progress['total_reports'] }}</h4>
                    <small class="text-secondary">Approved / submitted PDFs</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Milestones</span>
                        <span class="kpi-icon-pill pill-success"><i class="bi bi-flag-fill"></i></span>
                    </div>
                    <h4 class="fw-bold mb-1">{{ $progress['completed_milestones'] }} / {{ $progress['total_milestones'] }}</h4>
                    <small class="text-secondary">Submitted milestones</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Supervisors</span>
                        <span class="kpi-icon-pill"><i class="bi bi-people-fill"></i></span>
                    </div>
                    <h4 class="fw-bold mb-1">{{ $supervisorCount }} Assigned</h4>
                    <small class="text-secondary">Advisor &amp; industry mentor</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Chart.js Analytics Row --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0">Weekly Approved OJT Hours</h5>
                            <small class="text-secondary">Last 6 weeks (approved sessions only)</small>
                        </div>
                        <a href="{{ route('student.attendance.index') }}" class="btn btn-sm btn-outline-secondary">
                            Attendance History
                        </a>
                    </div>
                    <div class="chart-container">
                        <canvas id="dashboardWeeklyHoursChart" data-url="{{ route('api.dashboard.charts') }}"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-0">Hour Breakdown</h5>
                    <small class="text-secondary d-block mb-3">Approved vs. pending vs. remaining</small>
                    <div class="chart-container">
                        <canvas id="dashboardSecondaryChart" data-url="{{ route('api.dashboard.charts') }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Activity & Quick Actions --}}
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Recent Daily Logs</h5>
                        <a href="{{ route('student.logs.index') }}" class="btn btn-sm btn-internity">
                            <i class="bi bi-plus-lg me-1"></i>New Log
                        </a>
                    </div>

                    @forelse ($recentLogs as $log)
                        <div class="d-flex justify-content-between align-items-start py-2 border-bottom gap-2">
                            <div>
                                <div class="fw-semibold small">{{ $log->log_date?->format('M d, Y') }}</div>
                                <div class="text-secondary small">{{ Str::limit($log->tasks_completed, 90) }}</div>
                            </div>
                            <span class="badge {{ $log->status === 'approved' ? 'bg-success' : ($log->status === 'revision_requested' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                {{ ucwords(str_replace('_', ' ', $log->status)) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-secondary small mb-0 py-3 text-center">No daily accomplishment logs submitted yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Upcoming Milestones</h5>
                        <a href="{{ route('student.milestones.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>

                    @forelse ($upcomingMilestones as $milestone)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-semibold small">{{ $milestone->title }}</div>
                                <small class="text-secondary">Max {{ number_format($milestone->max_score, 0) }} pts</small>
                            </div>
                            <span class="badge bg-warning text-dark">
                                Due {{ $milestone->due_date?->format('M d') }}
                            </span>
                        </div>
                    @empty
                        <p class="text-secondary small mb-0 py-3 text-center">No upcoming milestones scheduled.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
