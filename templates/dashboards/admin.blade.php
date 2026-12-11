@extends('layouts.app')

@section('title', 'Administrator Dashboard')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Administrator Dashboard</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Welcome back, {{ auth()->user()->name }}. System-wide users, placements, analytics, and audit activity.
        </p>
    </div>
@endsection

@section('content')

    @php
        $summaryCards = [
            ['label' => 'Total Students', 'icon' => 'bi-people-fill', 'pill' => '', 'value' => $counts['students'], 'caption' => 'Registered student accounts'],
            ['label' => 'Faculty Advisors', 'icon' => 'bi-person-workspace', 'pill' => 'pill-info', 'value' => $counts['facultyAdvisors'], 'caption' => 'Registered faculty accounts'],
            ['label' => 'Industry Mentors', 'icon' => 'bi-person-badge-fill', 'pill' => 'pill-success', 'value' => $counts['industryMentors'], 'caption' => 'Registered mentor accounts'],
            ['label' => 'Partner Companies', 'icon' => 'bi-buildings-fill', 'pill' => '', 'value' => $counts['companies'], 'caption' => 'Registered organizations'],
            ['label' => 'Active Internships', 'icon' => 'bi-briefcase-fill', 'pill' => 'pill-success', 'value' => $counts['internships'], 'caption' => 'Currently ongoing placements'],
            ['label' => 'Active Milestones', 'icon' => 'bi-flag-fill', 'pill' => 'pill-info', 'value' => $counts['milestones'] ?? 0, 'caption' => 'Published OJT milestones'],
        ];
    @endphp

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        @foreach ($summaryCards as $card)
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card kpi-card shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary small fw-semibold">{{ $card['label'] }}</span>
                            <span class="kpi-icon-pill {{ $card['pill'] }}"><i class="bi {{ $card['icon'] }}"></i></span>
                        </div>
                        <h3 class="fw-bold mb-1">{{ number_format($card['value']) }}</h3>
                        <small class="text-secondary">{{ $card['caption'] }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Charts --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-0">System-Wide Approved OJT Hours</h5>
                    <small class="text-secondary d-block mb-3">Weekly aggregate across all trainees</small>
                    <div class="chart-container">
                        <canvas id="dashboardWeeklyHoursChart" data-url="{{ route('api.dashboard.charts') }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-0">Users by Role</h5>
                    <small class="text-secondary d-block mb-3">Account distribution</small>
                    <div class="chart-container">
                        <canvas id="dashboardSecondaryChart" data-url="{{ route('api.dashboard.charts') }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Registrations & Audit Trail --}}
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h5 class="fw-bold mb-0">Recent Registrations</h5>
                        <span class="badge bg-warning text-dark">Latest 5</span>
                    </div>
                    <p class="text-secondary small mb-4">Recently registered users across the system.</p>

                    @forelse ($recentUsers as $registeredUser)
                        <div class="d-flex align-items-center justify-content-between py-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle bg-warning bg-opacity-25 d-flex align-items-center justify-content-center"
                                     style="width: 40px; height: 40px; min-width: 40px;">
                                    <i class="bi bi-person-fill text-dark"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold">{{ $registeredUser->name }}</div>
                                    <div class="text-secondary small">{{ $registeredUser->email }}</div>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-secondary">
                                    {{ ucwords(str_replace('_', ' ', $registeredUser->role?->name ?? 'unassigned')) }}
                                </span>
                                <div class="text-secondary small mt-1">{{ $registeredUser->created_at?->format('M d, Y') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-secondary">No registered users found.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h5 class="fw-bold mb-0">Recent Audit Activity</h5>
                        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <p class="text-secondary small mb-3">Latest tracked administrative &amp; review actions.</p>

                    @forelse ($recentAuditLogs ?? [] as $log)
                        <div class="py-2 border-bottom small">
                            <div class="d-flex justify-content-between">
                                <strong class="text-truncate">{{ $log->action }}</strong>
                                <span class="text-secondary text-nowrap ms-2">{{ $log->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="text-secondary">
                                {{ $log->user?->name ?? 'System' }} &middot; {{ $log->ip_address }}
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-secondary small">
                            <i class="bi bi-shield-check fs-1 d-block mb-2"></i>
                            Audit activity will appear here as actions occur.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
