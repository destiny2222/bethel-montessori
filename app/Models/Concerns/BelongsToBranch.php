<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBranch
{
    /**
     * Initialize the BelongsToBranch trait on the model.
     */
    public static function bootBelongsToBranch(): void
    {
        static::creating(function ($model): void {
            if (empty($model->branch_id) && app()->bound('current_branch_id')) {
                $model->branch_id = app('current_branch_id');
            }
        });
    }

    /**
     * The branch this model belongs to.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Scope query to a specific branch or the current request's branch context.
     */
    #[Scope]
    protected function forBranch(Builder $query, Branch|string|null $branch = null): Builder
    {
        $branchId = $branch instanceof Branch
            ? $branch->id
            : ($branch ?? (app()->bound('current_branch_id') ? app('current_branch_id') : null));

        if ($branchId !== null) {
            return $query->where($this->qualifyColumn('branch_id'), $branchId);
        }

        return $query;
    }
}
