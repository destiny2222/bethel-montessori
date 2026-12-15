<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Holiday;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class HolidayPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.view')
            || $this->hasPermission($user, 'settings.manage');
    }

    public function view(User|Admin $user, Holiday $holiday): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.view', $holiday)
            || $this->canPerformOnBranchResource($user, 'settings.manage', $holiday);
    }

    public function create(User|Admin $user, ?string $branchId = null): bool
    {
        if (! $this->hasPermission($user, 'settings.manage') && ! $this->hasPermission($user, 'academics.manage')) {
            return false;
        }

        if ($branchId !== null && ! $user->canAccessBranch($branchId)) {
            return false;
        }

        return true;
    }

    public function update(User|Admin $user, Holiday $holiday): bool
    {
        return $this->canPerformOnBranchResource($user, 'settings.manage', $holiday)
            || $this->canPerformOnBranchResource($user, 'academics.manage', $holiday);
    }

    public function delete(User|Admin $user, Holiday $holiday): bool
    {
        return $this->canPerformOnBranchResource($user, 'settings.manage', $holiday)
            || $this->canPerformOnBranchResource($user, 'academics.manage', $holiday);
    }
}
