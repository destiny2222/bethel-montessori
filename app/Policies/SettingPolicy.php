<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Setting;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class SettingPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'settings.manage');
    }

    public function view(User|Admin $user, Setting $setting): bool
    {
        return $this->canPerformOnBranchResource($user, 'settings.manage', $setting);
    }

    public function update(User|Admin $user, ?string $branchId = null): bool
    {
        if (! $this->hasPermission($user, 'settings.manage')) {
            return false;
        }

        if ($branchId !== null && ! $user->canAccessBranch($branchId)) {
            return false;
        }

        return true;
    }
}
