<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Staff;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class StaffPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'staff.view');
    }

    public function view(User|Admin $user, Staff $staff): bool
    {
        if (! $this->belongsToUserBranch($user, $staff)) {
            return false;
        }

        if ($user instanceof User && $staff->user_id === $user->id) {
            return true;
        }

        return $this->hasPermission($user, 'staff.view');
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'staff.create');
    }

    public function update(User|Admin $user, Staff $staff): bool
    {
        return $this->canPerformOnBranchResource($user, 'staff.update', $staff);
    }

    public function delete(User|Admin $user, Staff $staff): bool
    {
        return $this->canPerformOnBranchResource($user, 'staff.delete', $staff);
    }
}
