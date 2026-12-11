@extends('layouts.app')

@section('title', 'Weekly PDF Reports')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Weekly Report Submissions</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Upload weekly PDF accomplishment reports (max 5 MB, stored securely in private storage).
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

    <div class="row g-4">
        {{-- Upload Form --}}
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Upload Weekly PDF</h5>
                    <p class="text-secondary small mb-3">Only verified PDF files up to 5 MB are accepted.</p>

                    <form method="POST" action="{{ route('student.reports.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="weekNumber" class="form-label small fw-semibold">Week Number</label>
                            <input type="number" id="weekNumber" name="week_number" class="form-control"
                                   min="1" max="52" value="{{ old('week_number', $nextWeek) }}" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="periodStart" class="form-label small fw-semibold">Period Start</label>
                                <input type="date" id="periodStart" name="reporting_period_start" class="form-control"
                                       value="{{ old('reporting_period_start', now()->startOfWeek()->toDateString()) }}" required>
                            </div>
                            <div class="col-6">
                                <label for="periodEnd" class="form-label small fw-semibold">Period End</label>
                                <input type="date" id="periodEnd" name="reporting_period_end" class="form-control"
                                       value="{{ old('reporting_period_end', now()->endOfWeek()->toDateString()) }}" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="reportFile" class="form-label small fw-semibold">PDF Document *</label>
                            <input type="file" id="reportFile" name="report_file" class="form-control"
                                   accept="application/pdf,.pdf" data-pdf-validate data-max-bytes="5242880" required>
                            <small class="text-secondary">Format: .pdf &middot; Max size: 5 MB</small>
                        </div>

                        <button type="submit" class="btn btn-internity w-100">
                            <i class="bi bi-cloud-arrow-up-fill me-2"></i>Upload Report
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Report List --}}
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Submitted Weekly Reports</h5>
                    <p class="text-secondary small mb-4">View review comments or replace reports when revision is requested.</p>

                    @forelse ($reports as $report)
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <span class="fw-bold">Week {{ $report->week_number }}</span>
                                    <small class="text-secondary ms-2">
                                        {{ $report->reporting_period_start?->format('M d') }}
                                        &ndash;
                                        {{ $report->reporting_period_end?->format('M d, Y') }}
                                    </small>
                                </div>
                                <span class="badge {{ $badgeMap[$report->status] ?? 'bg-secondary' }}">
                                    {{ ucwords(str_replace('_', ' ', $report->status)) }}
                                </span>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small mb-2">
                                <span class="text-secondary">
                                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                                    {{ $report->original_filename }}
                                    ({{ number_format($report->file_size / 1024, 1) }} KB)
                                </span>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('weekly-reports.download', ['report' => $report, 'preview' => 1]) }}"
                                       target="_blank" class="btn btn-sm btn-outline-secondary">
                                        Preview
                                    </a>
                                    <a href="{{ route('weekly-reports.download', $report) }}"
                                       class="btn btn-sm btn-outline-secondary">
                                        Download
                                    </a>
                                </div>
                            </div>

                            @if ($report->comments)
                                <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <strong>Reviewer Comments:</strong> {{ $report->comments }}
                                </div>
                            @endif

                            @if ($report->isReplaceableByStudent())
                                <form method="POST" action="{{ route('student.reports.replace', $report) }}"
                                      enctype="multipart/form-data" class="mt-2 d-flex flex-wrap gap-2 align-items-center">
                                    @csrf
                                    <input type="file" name="report_file" class="form-control form-control-sm flex-grow-1"
                                           accept="application/pdf,.pdf" data-pdf-validate data-max-bytes="5242880" required>
                                    <button type="submit" class="btn btn-sm btn-internity">Replace PDF</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-file-earmark-pdf fs-1 d-block mb-2"></i>
                            No weekly reports uploaded yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
