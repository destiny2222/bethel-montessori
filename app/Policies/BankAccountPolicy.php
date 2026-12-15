<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\BankAccount;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class BankAccountPolicy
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

    public function delete(User|Admin $user, BankAccount $bankAccount): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.delete', $bankAccount)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $bankAccount);
    }
}
