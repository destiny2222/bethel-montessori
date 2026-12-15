<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Branch;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class BranchPolicy
{
    use HandlesBranchAuthorization;

    /**
     * Determine whether the user can view any branches.
     */
    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'branches.view');
    }

    /**
     * Determine whether the user can view a specific branch.
     */
    public function view(User|Admin $user, Branch $branch): bool
    {
        return $this->canPerformOnBranchResource($user, 'branches.view', $branch);
    }

    /**
     * Determine whether the user can create branches.
     */
    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'branches.create');
    }

    /**
     * Determine whether the user can update a specific branch.
     */
    public function update(User|Admin $user, Branch $branch): bool
    {
        return $this->canPerformOnBranchResource($user, 'branches.update', $branch);
    }

    /**
     * Determine whether the user can delete a specific branch.
     */
    public function delete(User|Admin $user, Branch $branch): bool
    {
        return $this->hasPermission($user, 'branches.delete');
    }
}
