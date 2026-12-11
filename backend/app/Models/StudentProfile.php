<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_number',
    'program',
    'year_level',
    'contact_number',
])]
class StudentProfile extends Model
{
    /**
     * Get the user account associated with this student profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the internship placements associated with this student.
     */
    public function internshipPlacements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'student_id');
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class, 'student_id');
    }

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class, 'student_id');
    }

    public function weeklyReports(): HasMany
    {
        return $this->hasMany(WeeklyReport::class, 'student_id');
    }

    public function milestoneSubmissions(): HasMany
    {
        return $this->hasMany(MilestoneSubmission::class, 'student_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'student_id');
    }

    public function activePlacement(): ?InternshipPlacement
    {
        return $this->internshipPlacements()
            ->with(['company', 'supervisorAssignments.supervisor.role'])
            ->where('status', 'active')
            ->latest('start_date')
            ->first()
            ?? $this->internshipPlacements()
                ->with(['company', 'supervisorAssignments.supervisor.role'])
                ->latest('start_date')
                ->first();
    }
}
