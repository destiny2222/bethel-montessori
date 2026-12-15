<?php

namespace App\Policies;

use App\Models\AcademicSession;
use App\Models\Admin;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class AcademicSessionPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.view');
    }

    public function view(User|Admin $user, AcademicSession $academicSession): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.view', $academicSession);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.create');
    }

    public function update(User|Admin $user, AcademicSession $academicSession): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.update', $academicSession);
    }

    public function delete(User|Admin $user, AcademicSession $academicSession): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.delete', $academicSession);
    }
}
