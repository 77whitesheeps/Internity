<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\DailyLog;
use App\Models\EvaluationCriterion;
use App\Models\InternshipPlacement;
use App\Models\Milestone;
use App\Models\MilestoneSubmission;
use App\Models\StudentProfile;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Models\WeeklyReport;
use Database\Seeders\EvaluationCriterionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OjtFullWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, EvaluationCriterionSeeder::class]);
    }

    /**
     * @return array{studentUser: User, student: StudentProfile, faculty: User, mentor: User, placement: InternshipPlacement}
     */
    private function createAssignedScenario(string $status = 'active', int $weeksAgo = 3): array
    {
        $studentUser = User::factory()->create(['name' => 'Juan Trainee']);
        $student = $studentUser->studentProfile()->create([
            'student_number' => '2026-'.random_int(1000, 9999),
            'program' => 'BS Computer Science',
            'year_level' => 4,
            'contact_number' => '09170001111',
        ]);

        $faculty = User::factory()->facultyAdvisor()->create(['name' => 'Prof. Advisor']);
        $mentor = User::factory()->industryMentor()->create(['name' => 'Engr. Mentor']);
        $company = Company::create(['company_name' => 'Tech Corp']);

        $placement = InternshipPlacement::create([
            'student_id' => $student->id,
            'company_id' => $company->id,
            'start_date' => now()->subWeeks($weeksAgo)->toDateString(),
            'end_date' => now()->addWeeks(9)->toDateString(),
            'required_hours' => 400,
            'status' => $status,
        ]);

        SupervisorAssignment::create([
            'placement_id' => $placement->id,
            'supervisor_id' => $faculty->id,
            'assignment_type' => 'faculty_advisor',
            'assigned_at' => now(),
        ]);

        SupervisorAssignment::create([
            'placement_id' => $placement->id,
            'supervisor_id' => $mentor->id,
            'assignment_type' => 'industry_mentor',
            'assigned_at' => now(),
        ]);

        return compact('studentUser', 'student', 'faculty', 'mentor', 'placement');
    }

    public function test_student_can_update_profile_and_view_placement(): void
    {
        $ctx = $this->createAssignedScenario();

        $this->actingAs($ctx['studentUser'])
            ->get(route('student.profile.show'))
            ->assertOk()
            ->assertSee('Tech Corp')
            ->assertSee('Prof. Advisor')
            ->assertSee('Engr. Mentor');

        $this->actingAs($ctx['studentUser'])
            ->put(route('student.profile.update'), [
                'name' => 'Juan Updated',
                'contact_number' => '09189998888',
                'program' => 'BSCS',
                'year_level' => 4,
            ])
            ->assertRedirect(route('student.profile.show'));

        $this->assertSame('Juan Updated', $ctx['studentUser']->fresh()->name);
        $this->assertSame('09189998888', $ctx['student']->fresh()->contact_number);
    }

    public function test_attendance_clock_in_out_prevents_duplicates_and_supports_supervisor_approval(): void
    {
        $ctx = $this->createAssignedScenario();
        $unassignedFaculty = User::factory()->facultyAdvisor()->create();

        // Clock in
        $this->actingAs($ctx['studentUser'])
            ->postJson(route('student.attendance.clock-in'))
            ->assertCreated()
            ->assertJsonPath('session.status', 'active');

        // Duplicate clock-in blocked with 409
        $this->actingAs($ctx['studentUser'])
            ->postJson(route('student.attendance.clock-in'))
            ->assertStatus(409);

        // Clock out computes duration on backend and enters pending
        $clockOutRes = $this->actingAs($ctx['studentUser'])
            ->postJson(route('student.attendance.clock-out'))
            ->assertOk()
            ->assertJsonPath('session.status', 'pending');

        $session = AttendanceSession::findOrFail($clockOutRes->json('session.id'));
        $this->assertGreaterThanOrEqual(1, $session->rendered_minutes);

        // Unassigned supervisor cannot approve (403)
        $this->actingAs($unassignedFaculty)
            ->patchJson(route('faculty.attendance.approve', $session))
            ->assertForbidden();

        // Assigned mentor approves transactionally & audit log is recorded
        $this->actingAs($ctx['mentor'])
            ->patchJson(route('mentor.attendance.approve', $session))
            ->assertOk()
            ->assertJsonPath('status', 'approved');

        $this->assertSame('approved', $session->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $ctx['mentor']->id,
            'action' => 'approve_attendance',
        ]);
    }

    public function test_daily_log_submission_ajax_filter_and_review_workflow(): void
    {
        $ctx = $this->createAssignedScenario();

        // Save as draft then edit and submit
        $this->actingAs($ctx['studentUser'])
            ->post(route('student.logs.store'), [
                'log_date' => now()->toDateString(),
                'tasks_completed' => 'Drafted initial database schema and routes.',
                'challenges' => 'Minor migration issue.',
                'learnings' => 'Foreign key constraints.',
                'submit_action' => 'draft',
            ])
            ->assertRedirect(route('student.logs.index'));

        $log = DailyLog::where('student_id', $ctx['student']->id)->firstOrFail();
        $this->assertSame('draft', $log->status);

        $this->actingAs($ctx['studentUser'])
            ->put(route('student.logs.update', $log), [
                'tasks_completed' => 'Finalized 3NF migrations and unit tests.',
                'submit_action' => 'submit',
            ])
            ->assertRedirect(route('student.logs.index'));

        $this->assertSame('submitted', $log->fresh()->status);

        // Supervisor AJAX filter finds the submitted log
        $this->actingAs($ctx['faculty'])
            ->getJson(route('faculty.logs.search', ['status' => 'submitted']))
            ->assertOk()
            ->assertJsonPath('count', 1);

        // Supervisor approves log via AJAX
        $this->actingAs($ctx['faculty'])
            ->patchJson(route('faculty.logs.review', $log), [
                'status' => 'approved',
                'feedback' => 'Well documented.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'approved');

        // Student can no longer edit once approved
        $this->actingAs($ctx['studentUser'])
            ->put(route('student.logs.update', $log), [
                'tasks_completed' => 'Attempted tamper after approval.',
            ])
            ->assertForbidden();
    }

    public function test_weekly_pdf_upload_validation_authorization_and_replacement(): void
    {
        Storage::fake('local');
        $ctx = $this->createAssignedScenario();
        $otherStudent = User::factory()->create();
        $otherStudent->studentProfile()->create([
            'student_number' => '2026-9999',
            'program' => 'BSCS',
            'year_level' => 4,
        ]);

        // Reject non-PDF upload
        $this->actingAs($ctx['studentUser'])
            ->post(route('student.reports.store'), [
                'week_number' => 1,
                'reporting_period_start' => now()->subDays(6)->toDateString(),
                'reporting_period_end' => now()->toDateString(),
                'report_file' => UploadedFile::fake()->create('malicious.txt', 50, 'text/plain'),
            ])
            ->assertSessionHasErrors('report_file');

        // Upload genuine PDF
        $pdfFile = UploadedFile::fake()->create('week1.pdf', 120, 'application/pdf');
        $this->actingAs($ctx['studentUser'])
            ->post(route('student.reports.store'), [
                'week_number' => 1,
                'reporting_period_start' => now()->subDays(6)->toDateString(),
                'reporting_period_end' => now()->toDateString(),
                'report_file' => $pdfFile,
            ])
            ->assertRedirect(route('student.reports.index'));

        $report = WeeklyReport::where('student_id', $ctx['student']->id)->firstOrFail();
        Storage::disk('local')->assertExists($report->file_path);

        // Owner and assigned faculty can download; other student gets 403
        $this->actingAs($ctx['studentUser'])->get(route('weekly-reports.download', $report))->assertOk();
        $this->actingAs($ctx['faculty'])->get(route('weekly-reports.download', $report))->assertOk();
        $this->actingAs($otherStudent)->get(route('weekly-reports.download', $report))->assertForbidden();

        // Faculty requests revision, then student replaces PDF
        $this->actingAs($ctx['faculty'])
            ->patch(route('faculty.reports.review', $report), [
                'status' => 'revision_requested',
                'comments' => 'Please attach signed DTR page.',
            ])
            ->assertRedirect(route('faculty.reports.index'));

        $this->actingAs($ctx['studentUser'])
            ->post(route('student.reports.replace', $report), [
                'report_file' => UploadedFile::fake()->create('week1-v2.pdf', 140, 'application/pdf'),
            ])
            ->assertRedirect(route('student.reports.index'));

        $this->assertSame('submitted', $report->fresh()->status);
        $this->assertSame('week1-v2.pdf', $report->fresh()->original_filename);
    }

    public function test_milestones_grading_and_weighted_rubric_evaluations(): void
    {
        $ctx = $this->createAssignedScenario();

        // Faculty creates milestone
        $this->actingAs($ctx['faculty'])
            ->post(route('faculty.milestones.store'), [
                'title' => 'Midterm Portfolio',
                'description' => 'Compile midterm evidence.',
                'due_date' => now()->addWeek()->toDateString(),
                'max_score' => 100,
            ])
            ->assertRedirect(route('faculty.milestones.index'));

        $milestone = Milestone::where('title', 'Midterm Portfolio')->firstOrFail();

        // Student submits milestone
        $this->actingAs($ctx['studentUser'])
            ->post(route('student.milestones.submit', $milestone), [
                'notes' => 'Completed all midterm tasks and documentation.',
            ])
            ->assertRedirect(route('student.milestones.index'));

        $submission = MilestoneSubmission::where('milestone_id', $milestone->id)->firstOrFail();

        // Faculty grades submission
        $this->actingAs($ctx['faculty'])
            ->patch(route('faculty.milestones.grade', $submission), [
                'score' => 94.5,
                'status' => 'graded',
                'feedback' => 'Excellent work!',
            ])
            ->assertRedirect(route('faculty.milestones.index'));

        $this->assertSame(94.5, $submission->fresh()->score);

        // Mentor submits rubric evaluation (all criteria = 90 -> weighted score 90.0%)
        $scores = EvaluationCriterion::where('is_active', true)
            ->pluck('id')
            ->mapWithKeys(fn ($id) => [$id => 90])
            ->all();

        $this->actingAs($ctx['mentor'])
            ->post(route('mentor.evaluations.store'), [
                'placement_id' => $ctx['placement']->id,
                'scores' => $scores,
                'comments' => 'Strong initiative and coding quality.',
            ])
            ->assertRedirect(route('mentor.milestones.index'));

        $this->actingAs($ctx['studentUser'])
            ->get(route('student.milestones.index'))
            ->assertOk()
            ->assertSee('94.5')
            ->assertSee('90.0%');
    }

    public function test_risk_monitoring_ajax_charts_reports_and_audit_logs(): void
    {
        $ctx = $this->createAssignedScenario('active', 6);
        $admin = User::factory()->administrator()->create();

        // Behind-schedule student with 0 approved hours after 6 weeks & 0 reports -> High/Critical risk
        $riskRes = $this->actingAs($ctx['faculty'])
            ->getJson(route('faculty.risk.data'))
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->assertContains($riskRes->json('data.0.risk.level'), ['high', 'critical']);

        // Chart.js JSON endpoint works for all 4 roles
        $this->actingAs($ctx['studentUser'])->getJson(route('api.dashboard.charts'))
            ->assertOk()->assertJsonPath('role', 'student');
        $this->actingAs($ctx['faculty'])->getJson(route('api.dashboard.charts'))
            ->assertOk()->assertJsonPath('role', 'faculty_advisor');
        $this->actingAs($ctx['mentor'])->getJson(route('api.dashboard.charts'))
            ->assertOk()->assertJsonPath('role', 'industry_mentor');
        $this->actingAs($admin)->getJson(route('api.dashboard.charts'))
            ->assertOk()->assertJsonPath('role', 'administrator');

        // Extra Credit #1: PDF & CSV exports
        $this->actingAs($ctx['studentUser'])
            ->get(route('reports.student.pdf', $ctx['student']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($ctx['faculty'])
            ->get(route('reports.attendance.csv'))
            ->assertOk();

        $this->actingAs($ctx['faculty'])
            ->get(route('reports.risk.csv'))
            ->assertOk();

        // Extra Credit #2: Audit logs accessible to admin, forbidden to student
        $this->assertGreaterThanOrEqual(3, AuditLog::count());
        $this->actingAs($admin)->get(route('admin.audit-logs.index'))->assertOk()->assertSee('export_student_pdf');
        $this->actingAs($ctx['studentUser'])->get(route('admin.audit-logs.index'))->assertForbidden();
    }
}
