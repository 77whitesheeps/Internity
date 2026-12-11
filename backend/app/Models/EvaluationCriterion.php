<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'weight',
    'is_active',
])]
class EvaluationCriterion extends Model
{
    protected $table = 'evaluation_criteria';

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'criterion_id');
    }

    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
