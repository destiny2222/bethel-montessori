<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\FeeGroup;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class FeeGroupPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.view');
    }

    public function view(User|Admin $user, FeeGroup $feeGroup): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.view', $feeGroup);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.create') || $this->hasPermission($user, 'fees.manage');
    }

    public function update(User|Admin $user, FeeGroup $feeGroup): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.update', $feeGroup)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeGroup);
    }

    public function delete(User|Admin $user, FeeGroup $feeGroup): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.delete', $feeGroup)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeGroup);
    }
}
