<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class PaymentMethodPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.view');
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.create') || $this->hasPermission($user, 'fees.manage');
    }

    public function delete(User|Admin $user, PaymentMethod $paymentMethod): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.delete', $paymentMethod)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $paymentMethod);
    }
}
