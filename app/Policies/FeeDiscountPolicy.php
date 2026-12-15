<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\FeeDiscount;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class FeeDiscountPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.view');
    }

    public function view(User|Admin $user, FeeDiscount $feeDiscount): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.view', $feeDiscount);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.create') || $this->hasPermission($user, 'fees.manage');
    }

    public function update(User|Admin $user, FeeDiscount $feeDiscount): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.update', $feeDiscount)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeDiscount);
    }

    public function delete(User|Admin $user, FeeDiscount $feeDiscount): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.delete', $feeDiscount)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $feeDiscount);
    }
}
