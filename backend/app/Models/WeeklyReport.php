<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'placement_id',
    'week_number',
    'reporting_period_start',
    'reporting_period_end',
    'file_path',
    'original_filename',
    'mime_type',
    'file_size',
    'status',
    'comments',
    'submitted_at',
    'reviewed_by',
    'reviewed_at',
])]
class WeeklyReport extends Model
{
    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'placement_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isReplaceableByStudent(): bool
    {
        return in_array($this->status, ['revision_requested', 'rejected'], true);
    }

    protected function casts(): array
    {
        return [
            'reporting_period_start' => 'date',
            'reporting_period_end' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'week_number' => 'integer',
            'file_size' => 'integer',
        ];
    }
}
