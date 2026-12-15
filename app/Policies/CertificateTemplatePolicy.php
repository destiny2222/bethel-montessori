<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\CertificateTemplate;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class CertificateTemplatePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'certificates.view')
            || $this->hasPermission($user, 'certificates.generate');
    }

    public function view(User|Admin $user, CertificateTemplate $template): bool
    {
        return $this->canPerformOnBranchResource($user, 'certificates.view', $template)
            || $this->canPerformOnBranchResource($user, 'certificates.generate', $template);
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

    public function update(User|Admin $user, CertificateTemplate $template): bool
    {
        return $this->canPerformOnBranchResource($user, 'certificates.generate', $template);
    }

    public function delete(User|Admin $user, CertificateTemplate $template): bool
    {
        return $this->canPerformOnBranchResource($user, 'certificates.generate', $template);
    }
}
