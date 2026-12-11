<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'milestone_id',
    'student_id',
    'placement_id',
    'notes',
    'file_path',
    'original_filename',
    'score',
    'feedback',
    'status',
    'submitted_at',
    'graded_by',
    'graded_at',
])]
class MilestoneSubmission extends Model
{
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'placement_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }
}
