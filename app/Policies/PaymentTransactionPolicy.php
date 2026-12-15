<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class PaymentTransactionPolicy
{
    use HandlesBranchAuthorization;

    public function view(User|Admin $user, PaymentTransaction $transaction): bool
    {
        if (! $this->belongsToUserBranch($user, $transaction)) {
            return false;
        }

        if ($user instanceof User) {
            if ($user->hasRole('student') && $transaction->student?->user_id === $user->id) {
                return true;
            }

            if ($user->hasRole('parent')) {
                return $transaction->student()
                    ->whereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id))
                    ->exists();
            }

            if ($user->hasAnyRole(['student', 'parent']) && ! $user->hasAnyRole(['super_admin', 'school_admin', 'accountant'])) {
                return false;
            }
        }

        return $this->hasPermission($user, 'fees.view') || $this->hasPermission($user, 'fees.collect');
    }

    public function initiateForInvoice(User|Admin $user, Invoice $invoice): bool
    {
        if (! $this->belongsToUserBranch($user, $invoice)) {
            return false;
        }

        if ($user instanceof User) {
            if ($user->hasRole('student') && $invoice->student?->user_id === $user->id) {
                return true;
            }

            if ($user->hasRole('parent')) {
                return $invoice->student()
                    ->whereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id))
                    ->exists();
            }

            if ($user->hasAnyRole(['student', 'parent']) && ! $user->hasAnyRole(['super_admin', 'school_admin', 'accountant'])) {
                return false;
            }
        }

        return $this->hasPermission($user, 'fees.collect') || $this->hasPermission($user, 'fees.manage');
    }
}
