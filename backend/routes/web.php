<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardAnalyticsController;
use App\Http\Controllers\Faculty\DashboardController as FacultyDashboardController;
use App\Http\Controllers\Mentor\DashboardController as MentorDashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StaticAssetController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\DailyLogController as StudentDailyLogController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\MilestoneController as StudentMilestoneController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\WeeklyReportController as StudentWeeklyReportController;
use App\Http\Controllers\Supervisor\AttendanceReviewController;
use App\Http\Controllers\Supervisor\DailyLogReviewController;
use App\Http\Controllers\Supervisor\MilestoneEvaluationController;
use App\Http\Controllers\Supervisor\PlacementManagementController;
use App\Http\Controllers\Supervisor\RiskMonitoringController;
use App\Http\Controllers\Supervisor\StudentManagementController;
use App\Http\Controllers\Supervisor\WeeklyReportReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Serve project-root static/ assets directly (zero Vite/Node/symlink requirement)
Route::get('/static/{path}', [StaticAssetController::class, 'serve'])
    ->where('path', '.*')
    ->name('static.asset');

/*
|--------------------------------------------------------------------------
| Guest Routes (Throttled)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Role-based dashboard redirection
    Route::get('/dashboard', function () {
        $route = auth()->user()->dashboardRoute();

        abort_unless($route, 403, 'Your account does not have a valid system role.');

        return redirect()->route($route);
    })->name('dashboard');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Shared JSON Analytics Endpoint (Chart.js, Rate-Limited)
    Route::get('/api/dashboard/charts', [DashboardAnalyticsController::class, 'charts'])
        ->middleware('throttle:internity-api')
        ->name('api.dashboard.charts');

    // Shared Authorized Private Document Downloads
    Route::get('/weekly-reports/{report}/download', [StudentWeeklyReportController::class, 'download'])
        ->name('weekly-reports.download');
    Route::get('/milestone-submissions/{submission}/download', [StudentMilestoneController::class, 'downloadAttachment'])
        ->name('milestones.attachments.download');

    // Extra Credit #1: Automated PDF / CSV Reporting Engine (Rate-Limited + Audited)
    Route::middleware(['throttle:internity-api'])->group(function () {
        Route::get('/reports/students/{student}/summary.pdf', [ReportController::class, 'studentSummaryPdf'])
            ->middleware('audit:export_student_pdf')
            ->name('reports.student.pdf');
        Route::get('/reports/attendance.csv', [ReportController::class, 'attendanceCsv'])
            ->middleware('audit:export_attendance_csv')
            ->name('reports.attendance.csv');
        Route::get('/reports/risk-summary.csv', [ReportController::class, 'riskSummaryCsv'])
            ->middleware('audit:export_risk_csv')
            ->name('reports.risk.csv');
    });

    /*
    |--------------------------------------------------------------------------
    | Administrator Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:administrator')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('/audit-logs/search', [AuditLogController::class, 'search'])
                ->middleware('throttle:internity-api')
                ->name('audit-logs.search');
        });

    /*
    |--------------------------------------------------------------------------
    | Faculty Advisor Routes (Modules 1-7)
    |--------------------------------------------------------------------------
    */
    Route::prefix('faculty')
        ->name('faculty.')
        ->middleware('role:faculty_advisor')
        ->group(function () {
            Route::get('/dashboard', [FacultyDashboardController::class, 'index'])->name('dashboard');

            // Module 1: Student Management & Assignment
            Route::get('/students', [StudentManagementController::class, 'index'])->name('students.index');
            Route::get('/students/search', [StudentManagementController::class, 'search'])
                ->middleware('throttle:internity-api')
                ->name('students.search');
            Route::get('/students/{student}', [StudentManagementController::class, 'show'])->name('students.show');

            // Internship Placements & Supervisor Assignments
            Route::get('/placements', [PlacementManagementController::class, 'index'])->name('placements.index');
            Route::post('/placements', [PlacementManagementController::class, 'store'])
                ->middleware('audit:create_placement')
                ->name('placements.store');
            Route::patch('/placements/{placement}/status', [PlacementManagementController::class, 'updateStatus'])
                ->middleware(['throttle:internity-api', 'audit:update_placement_status'])
                ->name('placements.status');
            Route::put('/placements/{placement}/assign', [PlacementManagementController::class, 'assignSupervisors'])
                ->middleware('audit:assign_supervisors')
                ->name('placements.assign');

            // Module 2: Attendance Review & Approval
            Route::get('/attendance', [AttendanceReviewController::class, 'index'])->name('attendance.index');
            Route::patch('/attendance/{session}/approve', [AttendanceReviewController::class, 'approve'])
                ->middleware(['throttle:internity-api', 'audit:approve_attendance'])
                ->name('attendance.approve');
            Route::patch('/attendance/{session}/reject', [AttendanceReviewController::class, 'reject'])
                ->middleware(['throttle:internity-api', 'audit:reject_attendance'])
                ->name('attendance.reject');

            // Module 3: Daily Log Review
            Route::get('/logs', [DailyLogReviewController::class, 'index'])->name('logs.index');
            Route::get('/logs/search', [DailyLogReviewController::class, 'search'])
                ->middleware('throttle:internity-api')
                ->name('logs.search');
            Route::patch('/logs/{log}/review', [DailyLogReviewController::class, 'review'])
                ->middleware(['throttle:internity-api', 'audit:review_daily_log'])
                ->name('logs.review');

            // Module 4: Weekly Report Review
            Route::get('/reports', [WeeklyReportReviewController::class, 'index'])->name('reports.index');
            Route::patch('/reports/{report}/review', [WeeklyReportReviewController::class, 'review'])
                ->middleware('audit:review_weekly_report')
                ->name('reports.review');

            // Module 5: Milestone & Rubric Evaluation Management
            Route::get('/milestones', [MilestoneEvaluationController::class, 'index'])->name('milestones.index');
            Route::post('/milestones', [MilestoneEvaluationController::class, 'storeMilestone'])
                ->middleware('audit:create_milestone')
                ->name('milestones.store');
            Route::patch('/milestones/submissions/{submission}/grade', [MilestoneEvaluationController::class, 'gradeSubmission'])
                ->middleware('audit:grade_milestone')
                ->name('milestones.grade');
            Route::post('/evaluations', [MilestoneEvaluationController::class, 'storeEvaluation'])
                ->middleware('audit:submit_evaluation')
                ->name('evaluations.store');

            // Module 6: Student Risk Monitoring (AJAX Table)
            Route::get('/risk-monitoring', [RiskMonitoringController::class, 'index'])->name('risk.index');
            Route::get('/risk-monitoring/data', [RiskMonitoringController::class, 'data'])
                ->middleware('throttle:internity-api')
                ->name('risk.data');
        });

    /*
    |--------------------------------------------------------------------------
    | Industry Mentor Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('mentor')
        ->name('mentor.')
        ->middleware('role:industry_mentor')
        ->group(function () {
            Route::get('/dashboard', [MentorDashboardController::class, 'index'])->name('dashboard');

            // Assigned Interns
            Route::get('/interns', [StudentManagementController::class, 'index'])->name('interns.index');
            Route::get('/interns/search', [StudentManagementController::class, 'search'])
                ->middleware('throttle:internity-api')
                ->name('interns.search');
            Route::get('/interns/{student}', [StudentManagementController::class, 'show'])->name('interns.show');

            // Attendance Review & Approval
            Route::get('/attendance', [AttendanceReviewController::class, 'index'])->name('attendance.index');
            Route::patch('/attendance/{session}/approve', [AttendanceReviewController::class, 'approve'])
                ->middleware(['throttle:internity-api', 'audit:approve_attendance'])
                ->name('attendance.approve');
            Route::patch('/attendance/{session}/reject', [AttendanceReviewController::class, 'reject'])
                ->middleware(['throttle:internity-api', 'audit:reject_attendance'])
                ->name('attendance.reject');

            // Daily Log Review
            Route::get('/logs', [DailyLogReviewController::class, 'index'])->name('logs.index');
            Route::get('/logs/search', [DailyLogReviewController::class, 'search'])
                ->middleware('throttle:internity-api')
                ->name('logs.search');
            Route::patch('/logs/{log}/review', [DailyLogReviewController::class, 'review'])
                ->middleware(['throttle:internity-api', 'audit:review_daily_log'])
                ->name('logs.review');

            // Weekly Report Review
            Route::get('/reports', [WeeklyReportReviewController::class, 'index'])->name('reports.index');
            Route::patch('/reports/{report}/review', [WeeklyReportReviewController::class, 'review'])
                ->middleware('audit:review_weekly_report')
                ->name('reports.review');

            // Performance Evaluations
            Route::get('/evaluations', [MilestoneEvaluationController::class, 'index'])->name('milestones.index');
            Route::post('/evaluations', [MilestoneEvaluationController::class, 'storeEvaluation'])
                ->middleware('audit:submit_evaluation')
                ->name('evaluations.store');
        });

    /*
    |--------------------------------------------------------------------------
    | Student Trainee Routes (Modules 1-6)
    |--------------------------------------------------------------------------
    */
    Route::prefix('student')
        ->name('student.')
        ->middleware('role:student')
        ->group(function () {
            // Module 5: Dashboard & OJT Progress
            Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');

            // Module 1: Student Profile & Internship Information
            Route::get('/profile', [StudentProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [StudentProfileController::class, 'update'])->name('profile.update');

            // Module 2: Attendance & Time Tracking (AJAX Clock-In/Out)
            Route::get('/attendance', [StudentAttendanceController::class, 'index'])->name('attendance.index');
            Route::post('/attendance/clock-in', [StudentAttendanceController::class, 'clockIn'])
                ->middleware('throttle:internity-api')
                ->name('attendance.clock-in');
            Route::post('/attendance/clock-out', [StudentAttendanceController::class, 'clockOut'])
                ->middleware('throttle:internity-api')
                ->name('attendance.clock-out');

            // Module 3: Daily Accomplishment Logs
            Route::get('/logs', [StudentDailyLogController::class, 'index'])->name('logs.index');
            Route::post('/logs', [StudentDailyLogController::class, 'store'])->name('logs.store');
            Route::put('/logs/{log}', [StudentDailyLogController::class, 'update'])->name('logs.update');
            Route::delete('/logs/{log}', [StudentDailyLogController::class, 'destroy'])->name('logs.destroy');

            // Module 4: Weekly Report Submission (PDF Upload & Replace)
            Route::get('/reports', [StudentWeeklyReportController::class, 'index'])->name('reports.index');
            Route::post('/reports', [StudentWeeklyReportController::class, 'store'])->name('reports.store');
            Route::post('/reports/{report}/replace', [StudentWeeklyReportController::class, 'replace'])
                ->name('reports.replace');

            // Module 6: Milestones & Evaluation Viewer
            Route::get('/milestones', [StudentMilestoneController::class, 'index'])->name('milestones.index');
            Route::post('/milestones/{milestone}/submit', [StudentMilestoneController::class, 'submit'])
                ->name('milestones.submit');
        });

});
