@extends('layouts.app')

@section('title', 'Faculty Advisor Dashboard')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Faculty Advisor Dashboard</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Welcome back, {{ auth()->user()->name }}. Live OJT analytics, pending reviews, and risk alerts.
        </p>
    </div>
@endsection

@section('content')

    {{-- KPI Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Assigned Students</span>
                        <span class="kpi-icon-pill"><i class="bi bi-people-fill"></i></span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($counts['assignedStudents'] ?? 0) }}</h3>
                    <small class="text-secondary">{{ number_format($counts['onTrack'] ?? 0) }} on track &middot; {{ number_format($counts['activeInterns'] ?? 0) }} active</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Needs Intervention</span>
                        <span class="kpi-icon-pill pill-danger"><i class="bi bi-exclamation-triangle-fill"></i></span>
                    </div>
                    <h3 class="fw-bold mb-1 text-danger">{{ number_format($counts['needsIntervention'] ?? 0) }}</h3>
                    <small class="text-secondary">High or Critical risk trainees</small>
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
                        <span class="text-secondary small fw-semibold">Milestones</span>
                        <span class="kpi-icon-pill pill-success"><i class="bi bi-flag-fill"></i></span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($counts['completedMilestoneSubmissions'] ?? 0) }}</h3>
                    <small class="text-secondary">Submissions across {{ number_format($counts['totalMilestones'] ?? 0) }} milestones</small>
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
                            <small class="text-secondary">Aggregated across all assigned trainees (last 6 weeks)</small>
                        </div>
                        <a href="{{ route('faculty.attendance.index') }}" class="btn btn-sm btn-outline-secondary">Review Hours</a>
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
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0">Risk Distribution</h5>
                            <small class="text-secondary">Live risk categories</small>
                        </div>
                        <a href="{{ route('faculty.risk.index') }}" class="btn btn-sm btn-outline-secondary">Details</a>
                    </div>
                    <div class="chart-container">
                        <canvas id="dashboardSecondaryChart" data-url="{{ route('api.dashboard.charts') }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Student Lists --}}
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">My Assigned Students</h5>
                        <a href="{{ route('faculty.students.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>

                    @forelse ($recentStudents ?? [] as $item)
                        @php($placement = $item['placement'])
                        @php($progress = $item['progress'])
                        <div class="d-flex flex-wrap align-items-center justify-content-between py-2 border-bottom gap-2">
                            <div>
                                <div class="fw-semibold">{{ $placement->student?->user?->name }}</div>
                                <small class="text-secondary">
                                    {{ $placement->student?->student_number }} &middot; {{ $placement->company?->company_name }}
                                    &middot; <strong>{{ number_format($progress['percentage'], 0) }}%</strong>
                                </small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-secondary">{{ ucfirst($placement->status) }}</span>
                                <a href="{{ route('faculty.students.show', $placement->student) }}" class="btn btn-sm btn-outline-secondary">Inspect</a>
                            </div>
                        </div>
                    @empty
                        <p class="text-secondary small text-center py-4 mb-0">No students assigned yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">At-Risk Trainees</h5>
                        <a href="{{ route('faculty.risk.index') }}" class="btn btn-sm btn-internity">Open Risk Table</a>
                    </div>

                    @forelse ($atRiskStudents ?? [] as $item)
                        <div class="d-flex justify-content-between align-items-start py-2 border-bottom gap-2">
                            <div>
                                <div class="fw-semibold small">{{ $item['placement']->student?->user?->name }}</div>
                                <small class="text-secondary">{{ $item['risk']['reasons'][0] ?? '' }}</small>
                            </div>
                            <span class="badge {{ $item['risk']['badge_class'] }}">{{ $item['risk']['label'] }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4 text-secondary small">
                            <i class="bi bi-shield-check fs-2 text-success d-block mb-2"></i>
                            All assigned trainees are currently on track.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
