<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\IssuedCertificate;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class IssuedCertificatePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        if ($user instanceof User && $user->hasAnyRole(['student', 'parent'])) {
            return true;
        }

        return $this->hasPermission($user, 'certificates.view')
            || $this->hasPermission($user, 'certificates.generate');
    }

    public function view(User|Admin $user, IssuedCertificate $certificate): bool
    {
        if (! $this->belongsToUserBranch($user, $certificate)) {
            return false;
        }

        if ($user instanceof User) {
            if ($user->hasRole('student') && $certificate->student?->user_id === $user->id) {
                return true;
            }

            if ($user->hasRole('parent')) {
                return $certificate->student()
                    ->whereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id))
                    ->exists();
            }

            if ($user->hasAnyRole(['student', 'parent']) && ! $user->hasAnyRole(['super_admin', 'school_admin'])) {
                return false;
            }
        }

        return $this->hasPermission($user, 'certificates.view')
            || $this->hasPermission($user, 'certificates.generate');
    }

    public function create(User|Admin $user, ?string $branchId = null): bool
    {
        if (! $this->hasPermission($user, 'certificates.generate')) {
            return false;
        }

        if ($branchId !== null && ! $user->canAccessBranch($branchId)) {
            return false;
        }

        return true;
    }

    public function delete(User|Admin $user, IssuedCertificate $certificate): bool
    {
        return $this->canPerformOnBranchResource($user, 'certificates.generate', $certificate);
    }
}
