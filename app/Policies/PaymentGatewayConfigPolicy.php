<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PaymentGatewayConfig;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class PaymentGatewayConfigPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'settings.manage')
            || $this->hasPermission($user, 'fees.manage');
    }

    public function view(User|Admin $user, PaymentGatewayConfig $config): bool
    {
        return $this->canPerformOnBranchResource($user, 'settings.manage', $config)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $config);
    }

    public function update(User|Admin $user, ?string $branchId = null): bool
    {
        if (! $this->hasPermission($user, 'settings.manage') && ! $this->hasPermission($user, 'fees.manage')) {
            return false;
        }

        if ($branchId !== null && ! $user->canAccessBranch($branchId)) {
            return false;
        }

        return true;
    }
}
