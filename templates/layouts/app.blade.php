<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') | Internity</title>

    <!-- Bootstrap 5.3 CSS (local copy in static/vendor) -->
    <link rel="stylesheet" href="{{ asset('static/vendor/bootstrap/css/bootstrap.min.css') }}">

    <!-- Bootstrap Icons (local copy in static/vendor) -->
    <link rel="stylesheet" href="{{ asset('static/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">

    <!-- Google Fonts: Inter (falls back to system fonts when offline) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <!-- Custom CSS overriding Bootstrap -->
    <link rel="stylesheet" href="{{ asset('static/css/app.css') }}">
</head>

<body class="dashboard-body">

    @php
        $user = auth()->user();
        $roleName = $user?->role?->name;
        $dashboardRoute = $user?->dashboardRoute() ?? 'home';
        $studentProfile = $roleName === 'student' ? $user->studentProfile : null;
    @endphp

    <!-- Mobile Backdrop -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Sidebar -->
    <aside class="dashboard-sidebar">

        <a href="{{ route($dashboardRoute) }}" class="sidebar-brand text-decoration-none">
            <i class="bi bi-hexagon-fill fs-4"></i>
            <span>INTERNITY</span>
        </a>

        <nav class="sidebar-nav">

            @switch($roleName)

                {{-- ========================================= --}}
                {{-- STUDENT TRAINEE NAVIGATION                --}}
                {{-- ========================================= --}}
                @case('student')

                    <div class="sidebar-section-label">Workspace</div>

                    <a href="{{ route('student.dashboard') }}"
                       class="sidebar-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>

                    <div class="sidebar-section-label">OJT Management</div>

                    <a href="{{ route('student.profile.show') }}"
                       class="sidebar-link {{ request()->routeIs('student.profile.*') ? 'active' : '' }}">
                        <i class="bi bi-person-circle"></i>
                        <span>Profile &amp; Placement</span>
                    </a>

                    <a href="{{ route('student.attendance.index') }}"
                       class="sidebar-link {{ request()->routeIs('student.attendance.*') ? 'active' : '' }}">
                        <i class="bi bi-clock-history"></i>
                        <span>Attendance &amp; Time</span>
                    </a>

                    <a href="{{ route('student.logs.index') }}"
                       class="sidebar-link {{ request()->routeIs('student.logs.*') ? 'active' : '' }}">
                        <i class="bi bi-journal-text"></i>
                        <span>Daily Logs</span>
                    </a>

                    <a href="{{ route('student.reports.index') }}"
                       class="sidebar-link {{ request()->routeIs('student.reports.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>Weekly Reports</span>
                    </a>

                    <div class="sidebar-section-label">Milestones &amp; Records</div>

                    <a href="{{ route('student.milestones.index') }}"
                       class="sidebar-link {{ request()->routeIs('student.milestones.*') ? 'active' : '' }}">
                        <i class="bi bi-flag"></i>
                        <span>Milestones &amp; Grades</span>
                    </a>

                    @if ($studentProfile)
                        <a href="{{ route('reports.student.pdf', $studentProfile) }}"
                           class="sidebar-link">
                            <i class="bi bi-download"></i>
                            <span>Download OJT PDF</span>
                        </a>
                    @endif

                    @break

                {{-- ========================================= --}}
                {{-- FACULTY ADVISOR NAVIGATION                --}}
                {{-- ========================================= --}}
                @case('faculty_advisor')

                    <div class="sidebar-section-label">Workspace</div>

                    <a href="{{ route('faculty.dashboard') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>

                    <div class="sidebar-section-label">Student Management</div>

                    <a href="{{ route('faculty.students.index') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.students.*') ? 'active' : '' }}">
                        <i class="bi bi-people"></i>
                        <span>My Students</span>
                    </a>

                    <a href="{{ route('faculty.placements.index') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.placements.*') ? 'active' : '' }}">
                        <i class="bi bi-briefcase"></i>
                        <span>Placements &amp; Assignments</span>
                    </a>

                    <a href="{{ route('faculty.risk.index') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.risk.*') ? 'active' : '' }}">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>Risk Monitoring</span>
                    </a>

                    <div class="sidebar-section-label">OJT Reviews</div>

                    <a href="{{ route('faculty.attendance.index') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.attendance.*') ? 'active' : '' }}">
                        <i class="bi bi-clock-history"></i>
                        <span>Attendance Approvals</span>
                    </a>

                    <a href="{{ route('faculty.logs.index') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.logs.*') ? 'active' : '' }}">
                        <i class="bi bi-journal-text"></i>
                        <span>Daily Log Reviews</span>
                    </a>

                    <a href="{{ route('faculty.reports.index') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.reports.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>Weekly Report Reviews</span>
                    </a>

                    <div class="sidebar-section-label">Assessment &amp; Exports</div>

                    <a href="{{ route('faculty.milestones.index') }}"
                       class="sidebar-link {{ request()->routeIs('faculty.milestones.*') ? 'active' : '' }}">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Milestones &amp; Rubric</span>
                    </a>

                    <a href="{{ route('reports.attendance.csv') }}" class="sidebar-link">
                        <i class="bi bi-filetype-csv"></i>
                        <span>Export Attendance CSV</span>
                    </a>

                    <a href="{{ route('reports.risk.csv') }}" class="sidebar-link">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                        <span>Export Risk CSV</span>
                    </a>

                    @break

                {{-- ========================================= --}}
                {{-- INDUSTRY MENTOR NAVIGATION                --}}
                {{-- ========================================= --}}
                @case('industry_mentor')

                    <div class="sidebar-section-label">Workspace</div>

                    <a href="{{ route('mentor.dashboard') }}"
                       class="sidebar-link {{ request()->routeIs('mentor.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>

                    <div class="sidebar-section-label">Intern Management</div>

                    <a href="{{ route('mentor.interns.index') }}"
                       class="sidebar-link {{ request()->routeIs('mentor.interns.*') ? 'active' : '' }}">
                        <i class="bi bi-people"></i>
                        <span>My Interns</span>
                    </a>

                    <a href="{{ route('mentor.attendance.index') }}"
                       class="sidebar-link {{ request()->routeIs('mentor.attendance.*') ? 'active' : '' }}">
                        <i class="bi bi-clock-history"></i>
                        <span>Attendance Approvals</span>
                    </a>

                    <a href="{{ route('mentor.logs.index') }}"
                       class="sidebar-link {{ request()->routeIs('mentor.logs.*') ? 'active' : '' }}">
                        <i class="bi bi-journal-text"></i>
                        <span>Daily Log Reviews</span>
                    </a>

                    <a href="{{ route('mentor.reports.index') }}"
                       class="sidebar-link {{ request()->routeIs('mentor.reports.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>Weekly Report Reviews</span>
                    </a>

                    <div class="sidebar-section-label">Evaluation &amp; Exports</div>

                    <a href="{{ route('mentor.milestones.index') }}"
                       class="sidebar-link {{ request()->routeIs('mentor.milestones.*') ? 'active' : '' }}">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Performance Evaluations</span>
                    </a>

                    <a href="{{ route('reports.attendance.csv') }}" class="sidebar-link">
                        <i class="bi bi-filetype-csv"></i>
                        <span>Export Attendance CSV</span>
                    </a>

                    @break

                {{-- ========================================= --}}
                {{-- ADMINISTRATOR NAVIGATION                  --}}
                {{-- ========================================= --}}
                @case('administrator')

                    <div class="sidebar-section-label">Workspace</div>

                    <a href="{{ route('admin.dashboard') }}"
                       class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>

                    <div class="sidebar-section-label">Security &amp; Reports</div>

                    <a href="{{ route('admin.audit-logs.index') }}"
                       class="sidebar-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
                        <i class="bi bi-shield-lock-fill"></i>
                        <span>Audit Logs</span>
                    </a>

                    <a href="{{ route('reports.attendance.csv') }}" class="sidebar-link">
                        <i class="bi bi-filetype-csv"></i>
                        <span>Export Attendance CSV</span>
                    </a>

                    <a href="{{ route('reports.risk.csv') }}" class="sidebar-link">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                        <span>Export Risk CSV</span>
                    </a>

                    @break

            @endswitch

            {{-- ACCOUNT SETTINGS --}}
            <div class="sidebar-section-label">Account</div>

            <button type="button"
                    class="sidebar-link w-100 border-0 bg-transparent text-start"
                    data-bs-toggle="modal"
                    data-bs-target="#settingsModal">
                <i class="bi bi-gear-fill"></i>
                <span>Settings</span>
            </button>

        </nav>

    </aside>

    <!-- Main area -->
    <div class="dashboard-main">

        <!-- Header -->
        <header class="dashboard-header">

            <div class="d-flex align-items-center gap-3 min-w-0">

                <button type="button"
                        class="sidebar-toggle"
                        id="sidebarToggle"
                        aria-label="Toggle sidebar">
                    <i class="bi bi-list"></i>
                </button>

                <div class="text-truncate">
                    @hasSection('page-heading')
                        @yield('page-heading')
                    @else
                        <h5 class="mb-0 fw-bold">Dashboard</h5>
                        <small class="text-muted d-none d-sm-block">
                            Internity Management System
                        </small>
                    @endif
                </div>

            </div>

            <div class="header-actions flex-shrink-0">

                <!-- Dark mode -->
                <button type="button"
                        class="header-icon-button"
                        id="themeToggle"
                        aria-label="Toggle dark mode"
                        title="Toggle dark mode">
                    <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                </button>

                <!-- Profile dropdown -->
                <div class="dropdown">

                    <button type="button"
                            class="btn d-flex align-items-center gap-2 border-0 p-1"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                        <div class="profile-avatar">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>

                        <div class="text-start d-none d-sm-block">
                            <div class="fw-semibold small">
                                {{ $user->name }}
                            </div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                {{ ucwords(str_replace('_', ' ', $roleName ?? 'unassigned')) }}
                            </div>
                        </div>

                        <i class="bi bi-chevron-down small"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2">

                        <li class="px-3 py-2">
                            <div class="fw-bold">{{ $user->name }}</div>
                            <small class="text-muted">{{ $user->email }}</small>
                        </li>

                        <li><hr class="dropdown-divider"></li>

                        @if ($roleName === 'student')
                            <li>
                                <a href="{{ route('student.profile.show') }}" class="dropdown-item rounded">
                                    <i class="bi bi-person me-2"></i>
                                    My Profile
                                </a>
                            </li>
                        @endif

                        <li>
                            <button type="button"
                                    class="dropdown-item rounded"
                                    data-bs-toggle="modal"
                                    data-bs-target="#settingsModal">
                                <i class="bi bi-gear me-2"></i>
                                Settings
                            </button>
                        </li>

                        <li><hr class="dropdown-divider"></li>

                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <button type="submit"
                                        class="dropdown-item rounded text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>
                                    Log out
                                </button>
                            </form>
                        </li>

                    </ul>
                </div>

            </div>
        </header>

        <!-- Page content -->
        <main class="dashboard-content">
            @yield('content')
        </main>

    </div>

    <!-- Settings modal -->
    <div class="modal fade" id="settingsModal" tabindex="-1"
         aria-labelledby="settingsModalLabel" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="settingsModalLabel">
                        <i class="bi bi-gear me-2"></i>
                        Settings
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <p class="mb-1 fw-semibold">Appearance</p>
                    <p class="text-muted small mb-0">
                        Use the moon or sun button in the header to toggle between light and dark mode.
                    </p>

                    <hr>

                    <p class="mb-1 fw-semibold">Account Info</p>
                    <p class="text-muted small mb-0">
                        Signed in as <strong>{{ $user->name }}</strong> ({{ $user->email }}) &middot;
                        Role: <span class="badge bg-warning text-dark">{{ ucwords(str_replace('_', ' ', $roleName ?? 'unassigned')) }}</span>
                    </p>
                </div>

            </div>

        </div>
    </div>

    <!-- Global Toast Notification Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
        <div id="appToast" class="toast align-items-center border-0" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="appToastBody"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5.3 Bundle JS & Chart.js (local copies in static/vendor) -->
    <script src="{{ asset('static/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('static/vendor/chartjs/chart.umd.min.js') }}"></script>

    <!-- Vanilla ES6+ modules (Fetch API, DOM manipulation, Chart.js integrations) -->
    <script type="module" src="{{ asset('static/js/app.js') }}"></script>
    <script type="module" src="{{ asset('static/js/supervisor-students.js') }}"></script>
    <script type="module" src="{{ asset('static/js/ojt-interactions.js') }}"></script>

    @stack('scripts')

</body>
</html>
