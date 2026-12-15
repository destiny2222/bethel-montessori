<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Guardian;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class GuardianPolicy
{
    use HandlesBranchAuthorization;

    /**
     * Determine whether the user can view any guardians.
     */
    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'guardians.view');
    }

    /**
     * Determine whether the user can view a specific guardian.
     */
    public function view(User|Admin $user, Guardian $guardian): bool
    {
        if (! $this->belongsToUserBranch($user, $guardian)) {
            return false;
        }

        if ($user instanceof User && $user->hasRole('parent') && $guardian->user_id === $user->id) {
            return true;
        }

        return $this->hasPermission($user, 'guardians.view');
    }

    /**
     * Determine whether the user can create guardians.
     */
    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'guardians.create');
    }

    /**
     * Determine whether the user can update a specific guardian.
     */
    public function update(User|Admin $user, Guardian $guardian): bool
    {
        return $this->canPerformOnBranchResource($user, 'guardians.update', $guardian);
    }

    /**
     * Determine whether the user can delete a specific guardian.
     */
    public function delete(User|Admin $user, Guardian $guardian): bool
    {
        return $this->canPerformOnBranchResource($user, 'guardians.delete', $guardian);
    }
}
