<?php

namespace Database\Seeders;

use App\Models\AttendanceSession;
use App\Models\Company;
use App\Models\DailyLog;
use App\Models\InternshipPlacement;
use App\Models\Milestone;
use App\Models\StudentProfile;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoOjtSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $studentProfile = StudentProfile::where('student_number', 'TEST-2026-001')->first();
        $faculty = User::where('email', 'faculty.test@usm.edu.ph')->first();
        $mentor = User::where('email', 'mentor.test@company.com')->first();

        if (! $studentProfile) {
            return;
        }

        $company = Company::firstOrCreate(
            ['company_name' => 'Mindanao Tech Solutions Inc.'],
            [
                'address' => 'Kabacan, Cotabato',
                'contact_email' => 'hr@mindanaotech.test',
                'contact_number' => '09171234567',
            ]
        );

        $placement = InternshipPlacement::firstOrCreate(
            [
                'student_id' => $studentProfile->id,
                'company_id' => $company->id,
            ],
            [
                'start_date' => now()->subWeeks(3)->toDateString(),
                'end_date' => now()->addMonths(3)->toDateString(),
                'required_hours' => 486,
                'status' => 'active',
            ]
        );

        if ($faculty) {
            SupervisorAssignment::firstOrCreate(
                [
                    'placement_id' => $placement->id,
                    'supervisor_id' => $faculty->id,
                    'assignment_type' => 'faculty_advisor',
                ],
                ['assigned_at' => now()]
            );
        }

        if ($mentor) {
            SupervisorAssignment::firstOrCreate(
                [
                    'placement_id' => $placement->id,
                    'supervisor_id' => $mentor->id,
                    'assignment_type' => 'industry_mentor',
                ],
                ['assigned_at' => now()]
            );
        }

        // Seed sample attendance sessions (approved + pending) for Chart.js & approval testing
        if (AttendanceSession::where('placement_id', $placement->id)->count() === 0) {
            foreach ([14, 10, 7, 3] as $daysAgo) {
                $in = now()->subDays($daysAgo)->setTime(8, 0);
                $out = $in->copy()->addHours(8);
                AttendanceSession::create([
                    'student_id' => $studentProfile->id,
                    'placement_id' => $placement->id,
                    'clock_in' => $in,
                    'clock_out' => $out,
                    'rendered_minutes' => 480,
                    'status' => 'approved',
                    'approved_by' => $mentor?->id ?? $faculty?->id,
                    'approved_at' => $out->copy()->addHours(2),
                ]);
            }

            $pendingIn = now()->subDay()->setTime(8, 15);
            AttendanceSession::create([
                'student_id' => $studentProfile->id,
                'placement_id' => $placement->id,
                'clock_in' => $pendingIn,
                'clock_out' => $pendingIn->copy()->addHours(7)->addMinutes(30),
                'rendered_minutes' => 450,
                'status' => 'pending',
            ]);
        }

        // Seed sample daily logs
        DailyLog::firstOrCreate(
            [
                'placement_id' => $placement->id,
                'log_date' => now()->subDays(2)->toDateString(),
            ],
            [
                'student_id' => $studentProfile->id,
                'tasks_completed' => 'Built REST endpoints and verified 3NF schema constraints with the engineering team.',
                'challenges' => 'Resolving database foreign-key cascade ordering.',
                'learnings' => 'Transactional consistency using Eloquent DB::transaction().',
                'status' => 'approved',
                'feedback' => 'Great technical breakdown.',
                'reviewed_by' => $faculty?->id,
                'reviewed_at' => now()->subDay(),
            ]
        );

        DailyLog::firstOrCreate(
            [
                'placement_id' => $placement->id,
                'log_date' => now()->subDay()->toDateString(),
            ],
            [
                'student_id' => $studentProfile->id,
                'tasks_completed' => 'Implemented responsive Bootstrap 5 dashboard cards and AJAX table filtering.',
                'challenges' => 'Ensuring zero horizontal overflow at 375px mobile width.',
                'learnings' => 'Bootstrap responsive utility classes and fetch() CSRF headers.',
                'status' => 'submitted',
            ]
        );

        // Seed initial milestones
        if ($faculty) {
            Milestone::firstOrCreate(
                ['title' => 'OJT Orientation & Training Plan Submission'],
                [
                    'created_by' => $faculty->id,
                    'description' => 'Upload signed internship training plan and company onboarding confirmation.',
                    'due_date' => now()->addDays(10)->toDateString(),
                    'max_score' => 100,
                ]
            );

            Milestone::firstOrCreate(
                ['title' => 'Midterm Accomplishment & Reflection Report'],
                [
                    'created_by' => $faculty->id,
                    'description' => 'Comprehensive midterm summary of rendered hours, deliverables, and skills gained.',
                    'due_date' => now()->addWeeks(5)->toDateString(),
                    'max_score' => 100,
                ]
            );
        }
    }
}
