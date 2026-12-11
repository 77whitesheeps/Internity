@extends('layouts.app')

@section('title', 'Weekly Report Reviews')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Weekly PDF Report Reviews</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Preview or download uploaded weekly reports and provide approval or revision instructions.
        </p>
    </div>
@endsection

@section('content')

    @php
        $badgeMap = [
            'submitted' => 'bg-warning text-dark',
            'approved' => 'bg-success',
            'revision_requested' => 'bg-info text-dark',
            'rejected' => 'bg-danger',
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

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">Submitted Weekly Reports ({{ $reports->count() }})</h5>
        <form method="GET" action="{{ route($routePrefix.'.reports.index') }}" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach ($statuses as $opt)
                    <option value="{{ $opt }}" {{ $status === $opt ? 'selected' : '' }}>
                        {{ ucwords(str_replace('_', ' ', $opt)) }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            @forelse ($reports as $report)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold">
                                {{ $report->student?->user?->name }}
                                <span class="text-secondary fw-normal small">({{ $report->student?->student_number }})</span>
                            </div>
                            <small class="text-secondary">
                                Week {{ $report->week_number }} &middot;
                                {{ $report->reporting_period_start?->format('M d') }}–{{ $report->reporting_period_end?->format('M d, Y') }}
                                &middot; {{ $report->original_filename }}
                            </small>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <span class="badge {{ $badgeMap[$report->status] ?? 'bg-secondary' }}">
                                {{ ucwords(str_replace('_', ' ', $report->status)) }}
                            </span>
                            <a href="{{ route('weekly-reports.download', ['report' => $report, 'preview' => 1]) }}"
                               target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye me-1"></i>Preview
                            </a>
                            <a href="{{ route('weekly-reports.download', $report) }}"
                               class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download"></i>
                            </a>
                        </div>
                    </div>

                    @if ($report->comments)
                        <div class="small text-secondary mb-2">
                            <strong>Current Comments:</strong> {{ $report->comments }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route($routePrefix.'.reports.review', $report) }}"
                          class="row g-2 align-items-center mt-2">
                        @csrf
                        @method('PATCH')
                        <div class="col-12 col-md-6">
                            <input type="text" name="comments" class="form-control form-control-sm"
                                   value="{{ $report->comments }}"
                                   placeholder="Comments or revision instructions...">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="approved" {{ $report->status === 'approved' ? 'selected' : '' }}>Approve</option>
                                <option value="revision_requested" {{ $report->status === 'revision_requested' ? 'selected' : '' }}>Request Revision</option>
                                <option value="rejected" {{ $report->status === 'rejected' ? 'selected' : '' }}>Reject</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 d-grid">
                            <button type="submit" class="btn btn-sm btn-internity">Save Review</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-file-earmark-pdf fs-1 d-block mb-2"></i>
                    No weekly reports submitted by assigned students yet.
                </div>
            @endforelse
        </div>
    </div>

@endsection
