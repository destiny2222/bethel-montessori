<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\FeeType;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class FeeTypePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.view');
    }

    public function view(User|Admin $user, FeeType $feeType): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.view', $feeType);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.create') || $this->hasPermission($user, 'fees.manage');
    }

    public function update(User|Admin $user, FeeType $feeType): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.update', $feeType)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeType);
    }

    public function delete(User|Admin $user, FeeType $feeType): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.delete', $feeType)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeType);
    }
}
