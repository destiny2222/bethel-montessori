<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Subject;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class SubjectPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.view');
    }

    public function view(User|Admin $user, Subject $subject): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.view', $subject);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.create');
    }

    public function update(User|Admin $user, Subject $subject): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.update', $subject);
    }

    public function delete(User|Admin $user, Subject $subject): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.delete', $subject);
    }
}
