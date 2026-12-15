<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\FeeMaster;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class FeeMasterPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.view');
    }

    public function view(User|Admin $user, FeeMaster $feeMaster): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.view', $feeMaster);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.create') || $this->hasPermission($user, 'fees.manage');
    }

    public function update(User|Admin $user, FeeMaster $feeMaster): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.update', $feeMaster)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeMaster);
    }

    public function delete(User|Admin $user, FeeMaster $feeMaster): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.delete', $feeMaster)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeMaster);
    }
}
