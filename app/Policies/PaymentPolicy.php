<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Payment;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class PaymentPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.view') || $this->hasPermission($user, 'fees.collect');
    }

    public function view(User|Admin $user, Payment $payment): bool
    {
        if (! $this->belongsToUserBranch($user, $payment)) {
            return false;
        }

        if ($user instanceof User) {
            if ($user->hasRole('student') && $payment->student?->user_id === $user->id) {
                return true;
            }

            if ($user->hasRole('parent')) {
                return $payment->student()
                    ->whereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id))
                    ->exists();
            }

            if ($user->hasAnyRole(['student', 'parent']) && ! $user->hasAnyRole(['super_admin', 'school_admin', 'accountant'])) {
                return false;
            }
        }

        return $this->hasPermission($user, 'fees.view') || $this->hasPermission($user, 'fees.collect');
    }

    public function create(User|Admin $user, ?string $branchId = null): bool
    {
        if (! $this->hasPermission($user, 'fees.collect')) {
            return false;
        }

        if ($branchId !== null && ! $user->canAccessBranch($branchId)) {
            return false;
        }

        return true;
    }
}
