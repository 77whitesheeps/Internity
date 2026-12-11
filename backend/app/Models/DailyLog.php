<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'placement_id',
    'log_date',
    'tasks_completed',
    'challenges',
    'learnings',
    'status',
    'feedback',
    'reviewed_by',
    'reviewed_at',
])]
class DailyLog extends Model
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

    public function isEditableByStudent(): bool
    {
        return in_array($this->status, ['draft', 'revision_requested'], true);
    }

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }
}
