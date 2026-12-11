@extends('layouts.app')

@section('title', 'Student Risk Monitoring')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Student Risk Monitoring</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Automated, rule-based risk classification using OJT pace, missing weekly reports, and overdue milestones.
        </p>
    </div>
@endsection

@section('content')

    {{-- Risk Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card kpi-card shadow-sm">
                <div class="card-body p-3">
                    <small class="text-secondary fw-semibold">Low Risk</small>
                    <h3 class="fw-bold text-success mb-0">{{ $summary['low'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card kpi-card shadow-sm">
                <div class="card-body p-3">
                    <small class="text-secondary fw-semibold">Moderate Risk</small>
                    <h3 class="fw-bold text-info mb-0">{{ $summary['moderate'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card kpi-card shadow-sm">
                <div class="card-body p-3">
                    <small class="text-secondary fw-semibold">High Risk</small>
                    <h3 class="fw-bold text-warning mb-0">{{ $summary['high'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card kpi-card shadow-sm">
                <div class="card-body p-3">
                    <small class="text-secondary fw-semibold">Critical</small>
                    <h3 class="fw-bold text-danger mb-0">{{ $summary['critical'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">
            Showing <span id="riskResultCount" class="fw-bold">{{ $records->count() }}</span> of {{ $summary['total'] }} assigned placements.
        </div>
        <a href="{{ route('reports.risk.csv') }}" class="btn btn-sm btn-internity">
            <i class="bi bi-filetype-csv me-1"></i>Export Risk Summary CSV
        </a>
    </div>

    {{-- AJAX Filter Form --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body p-3">
            <form id="riskFilterForm" data-url="{{ route('faculty.risk.data') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-6">
                    <label for="riskSearchInput" class="form-label small fw-semibold">Search Student / Company</label>
                    <input type="search" id="riskSearchInput" class="form-control" value="{{ $search }}"
                           placeholder="Search by name, student number, or company...">
                </div>
                <div class="col-12 col-sm-7 col-md-4">
                    <label for="riskLevelFilter" class="form-label small fw-semibold">Risk Category (AJAX)</label>
                    <select id="riskLevelFilter" class="form-select">
                        <option value="">All Risk Levels</option>
                        @foreach ($riskLevels as $level)
                            <option value="{{ $level }}" {{ $riskFilter === $level ? 'selected' : '' }}>
                                {{ ucfirst($level) }} Risk
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-5 col-md-2 d-grid">
                    <button type="button" id="riskFilterReset" class="btn btn-outline-secondary">Reset</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Risk Table --}}
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Student &amp; Company</th>
                            <th>Risk Status</th>
                            <th style="min-width: 170px;">Hours Progress</th>
                            <th>Compliance</th>
                            <th>Automated Reasons</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="riskTableBody">
                        @forelse ($records as $item)
                            @php($r = $item['risk'])
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $item['student_name'] }}</div>
                                    <small class="text-secondary font-monospace">
                                        {{ $item['student_number'] }} &middot; {{ $item['company_name'] }}
                                    </small>
                                </td>
                                <td>
                                    <span class="badge {{ $r['badge_class'] }}">{{ $r['label'] }}</span>
                                </td>
                                <td>
                                    <div class="small fw-semibold">
                                        {{ $r['approved_hours'] }} / {{ $item['required_hours'] }} hrs ({{ $r['completion_percentage'] }}%)
                                    </div>
                                    <div class="progress mt-1" style="height: 6px;">
                                        <div class="progress-bar bg-warning" style="width: {{ $r['completion_percentage'] }}%"></div>
                                    </div>
                                </td>
                                <td class="small">
                                    <div>Missing reports: <strong>{{ $r['missing_reports'] }}</strong></div>
                                    <div>Overdue milestones: <strong>{{ $r['overdue_milestones'] }}</strong></div>
                                </td>
                                <td>
                                    <ul class="small mb-0 ps-3 text-secondary">
                                        @foreach ($r['reasons'] as $reason)
                                            <li>{{ $reason }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="{{ $item['detail_url'] }}" class="btn btn-sm btn-outline-secondary">Profile</a>
                                    <a href="{{ $item['pdf_url'] }}" class="btn btn-sm btn-outline-warning" title="Download PDF Summary">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-secondary">
                                    No assigned students to evaluate yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
