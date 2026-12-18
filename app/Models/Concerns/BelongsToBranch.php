<?php

namespace App\Models\Concerns;

use App\Models\Admin;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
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

    /**
     * Scope query to the records the given user may see.
     *
     * Uses the request's resolved branch context when present; otherwise restricts
     * to every branch the user can access. Super admins without a branch context
     * see all branches, and guests see nothing.
     */
    #[Scope]
    protected function accessibleBy(Builder $query, ?Authenticatable $user): Builder
    {
        $column = $this->qualifyColumn('branch_id');

        if (app()->bound('current_branch_id')) {
            return $query->where($column, app('current_branch_id'));
        }

        if (! $user instanceof User && ! $user instanceof Admin) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isSuperAdmin()) {
            return $query;
        }

        $branchIds = $user->accessibleBranches()->pluck('id')
            ->when($user->branch_id, fn ($ids) => $ids->push($user->branch_id))
            ->unique()
            ->values();

        return $query->whereIn($column, $branchIds);
    }
}
