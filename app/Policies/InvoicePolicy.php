<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class InvoicePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.view');
    }

    public function view(User|Admin $user, Invoice $invoice): bool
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

        return $this->hasPermission($user, 'fees.view');
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'fees.create') || $this->hasPermission($user, 'fees.manage');
    }

    public function collect(User|Admin $user, Invoice $invoice): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.collect', $invoice);
    }

    public function delete(User|Admin $user, Invoice $invoice): bool
    {
        return $this->canPerformOnBranchResource($user, 'fees.delete', $invoice)
            || $this->canPerformOnBranchResource($user, 'fees.manage', $invoice);
    }
}
