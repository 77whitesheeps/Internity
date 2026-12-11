<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'placement_id',
    'clock_in',
    'clock_out',
    'rendered_minutes',
    'status',
    'rejection_reason',
    'approved_by',
    'approved_at',
])]
class AttendanceSession extends Model
{
    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'placement_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function casts(): array
    {
        return [
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'approved_at' => 'datetime',
            'rendered_minutes' => 'integer',
        ];
    }

    public function formattedDuration(): string
    {
        $minutes = (int) $this->rendered_minutes;
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return sprintf('%dh %02dm', $hours, $mins);
    }
}
