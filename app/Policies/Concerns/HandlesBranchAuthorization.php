<?php

namespace App\Policies\Concerns;

use App\Models\Admin;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait HandlesBranchAuthorization
{
    /**
     * Check if the user has the required Spatie permission.
     */
    protected function hasPermission(User|Admin $user, string $permission): bool
    {
        return $user->can($permission);
    }

    /**
     * Check if the user is assigned to / can access the branch of a given model or branch ID.
     */
    protected function belongsToUserBranch(User|Admin $user, Model|Branch|string $resource): bool
    {
        if ($resource instanceof Branch) {
            return $user->canAccessBranch($resource);
        }

        if (is_string($resource)) {
            return $user->canAccessBranch($resource);
        }

        $branchId = $resource->getAttribute('branch_id');

        if (empty($branchId)) {
            return false;
        }

        return $user->canAccessBranch($branchId);
    }

    /**
     * Enforce both:
     * 1. Spatie Permission: Does the user have the required permission?
     * 2. Branch Scoping: Is the record within a branch the user is assigned to?
     */
    protected function canPerformOnBranchResource(
        User|Admin $user,
        string $permission,
        Model|Branch|string $resource,
    ): bool {
        return $this->hasPermission($user, $permission)
            && $this->belongsToUserBranch($user, $resource);
    }
}
