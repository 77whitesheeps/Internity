@extends('layouts.app')

@section('title', 'My Profile & Placement')

@section('page-heading')
    <div>
        <h4 class="mb-0 fw-bold">Profile &amp; Internship Information</h4>
        <p class="text-secondary mb-0 small d-none d-sm-block">
            Manage your student details and inspect your assigned company and supervisors.
        </p>
    </div>
@endsection

@section('content')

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
        {{-- Update Personal Information --}}
        <div class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Personal &amp; Academic Information</h5>
                    <p class="text-secondary small mb-4">Keep your contact and academic details up to date.</p>

                    <form method="POST" action="{{ route('student.profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Institutional Email</label>
                            <input type="email" class="form-control" value="{{ $user->email }}" disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Student Number</label>
                            <input type="text" class="form-control font-monospace" value="{{ $student?->student_number }}" disabled>
                        </div>

                        <div class="mb-3">
                            <label for="profileName" class="form-label small fw-semibold">Full Name</label>
                            <input type="text" id="profileName" name="name" class="form-control"
                                   value="{{ old('name', $user->name) }}" maxlength="255" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-7">
                                <label for="profileProgram" class="form-label small fw-semibold">Program</label>
                                <input type="text" id="profileProgram" name="program" class="form-control"
                                       value="{{ old('program', $student?->program) }}" maxlength="100" required>
                            </div>
                            <div class="col-12 col-sm-5">
                                <label for="profileYear" class="form-label small fw-semibold">Year Level</label>
                                <select id="profileYear" name="year_level" class="form-select" required>
                                    @foreach ([1, 2, 3, 4, 5] as $yr)
                                        <option value="{{ $yr }}" {{ (int) old('year_level', $student?->year_level) === $yr ? 'selected' : '' }}>
                                            Year {{ $yr }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="profileContact" class="form-label small fw-semibold">Contact Number</label>
                            <input type="tel" id="profileContact" name="contact_number" class="form-control"
                                   value="{{ old('contact_number', $student?->contact_number) }}" maxlength="30" required>
                        </div>

                        <button type="submit" class="btn btn-internity">
                            <i class="bi bi-check-lg me-1"></i>Save Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Assigned Placement & Supervisors --}}
        <div class="col-12 col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Internship Placement Details</h5>
                        @if ($placement)
                            <span class="badge {{ $placement->status === 'active' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ ucfirst($placement->status) }}
                            </span>
                        @endif
                    </div>

                    @if ($placement)
                        @php
                            $faculty = $placement->supervisorAssignments->firstWhere('assignment_type', 'faculty_advisor')?->supervisor;
                            $mentor = $placement->supervisorAssignments->firstWhere('assignment_type', 'industry_mentor')?->supervisor;
                        @endphp

                        <dl class="row small mb-4">
                            <dt class="col-5 text-secondary">Partner Company</dt>
                            <dd class="col-7 fw-semibold">{{ $placement->company?->company_name ?? '—' }}</dd>

                            <dt class="col-5 text-secondary">Company Address</dt>
                            <dd class="col-7">{{ $placement->company?->address ?? '—' }}</dd>

                            <dt class="col-5 text-secondary">Start Date</dt>
                            <dd class="col-7">{{ $placement->start_date?->format('M d, Y') ?? '—' }}</dd>

                            <dt class="col-5 text-secondary">End Date</dt>
                            <dd class="col-7">{{ $placement->end_date?->format('M d, Y') ?? 'Ongoing' }}</dd>

                            <dt class="col-5 text-secondary">Required OJT Hours</dt>
                            <dd class="col-7 fw-semibold">{{ number_format($placement->required_hours, 2) }} hrs</dd>

                            <dt class="col-5 text-secondary">Faculty Advisor</dt>
                            <dd class="col-7">{{ $faculty?->name ?? 'Unassigned' }}</dd>

                            <dt class="col-5 text-secondary">Industry Mentor</dt>
                            <dd class="col-7 mb-0">{{ $mentor?->name ?? 'Unassigned' }}</dd>
                        </dl>

                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">Official Approved Progress</span>
                                <span class="fw-bold">{{ number_format($progress['percentage'], 1) }}%</span>
                            </div>
                            <div class="progress mb-2" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: {{ $progress['percentage'] }}%"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-secondary">
                                <span>{{ number_format($progress['approved_hours'], 2) }} hrs approved</span>
                                <span>{{ number_format($progress['remaining_hours'], 2) }} hrs remaining</span>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-building fs-1 d-block mb-2"></i>
                            No internship placement has been assigned to your account yet.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

@endsection
