<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'name',
    'grade',
    'min_score',
    'max_score',
    'grade_point',
    'remark',
    'is_active',
])]
class GradeScale extends Model
{
    use BelongsToBranch, HasUuids, SoftDeletes;

    protected $attributes = [
        'name' => 'Default Scale',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the matching GradeScale entry for a given numeric score in a branch.
     */
    public static function resolveForScore(string $branchId, float $score): ?self
    {
        return self::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->orderByDesc('min_score')
            ->first();
    }
}
