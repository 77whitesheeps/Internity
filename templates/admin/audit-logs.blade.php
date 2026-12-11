@extends('layouts.app')

@section('title', 'Audit Logs & Security')

@section('page-heading')
    <div>
        <h4 class="mb-1 fw-bold">Audit Logs &amp; Security Trail</h4>
        <p class="text-secondary mb-0 small">
            Automated middleware log of sensitive administrative approvals, reviews, assignments, and exports.
        </p>
    </div>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h5 class="fw-bold mb-1">Security Activity Log</h5>
            <p class="text-secondary small mb-0">
                Showing latest <span id="auditLogCount" class="fw-semibold">{{ $logs->count() }}</span> recorded events.
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('reports.attendance.csv') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-filetype-csv me-1"></i> Export Attendance CSV
            </a>
            <a href="{{ route('reports.risk.csv') }}" class="btn btn-sm btn-internity">
                <i class="bi bi-filetype-csv me-1"></i> Export Risk CSV
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-9">
                    <input type="search" class="form-control" name="search" value="{{ $search }}"
                           placeholder="Filter by action, user name, path, or IP address...">
                </div>
                <div class="col-12 col-md-3 d-grid">
                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-search me-1"></i> Filter Logs
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Timestamp</th>
                            <th>Actor</th>
                            <th>Action</th>
                            <th>Request</th>
                            <th class="pe-4">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="ps-4 text-nowrap">{{ $log->created_at?->format('M d, Y h:i A') }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $log->user?->name ?? 'System / Guest' }}</div>
                                    <span class="text-secondary">{{ ucwords(str_replace('_', ' ', $log->user?->role?->name ?? '—')) }}</span>
                                </td>
                                <td><span class="badge bg-warning text-dark">{{ $log->action }}</span></td>
                                <td class="font-monospace">
                                    <span class="badge bg-secondary me-1">{{ $log->method }}</span>
                                    {{ $log->path }}
                                </td>
                                <td class="pe-4 font-monospace">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    <i class="bi bi-shield-check fs-1 d-block mb-2"></i>
                                    No audit entries recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
