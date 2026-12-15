<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Assignment;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class AssignmentPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.view');
    }

    public function view(User|Admin $user, Assignment $assignment): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.view', $assignment);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.create');
    }

    public function update(User|Admin $user, Assignment $assignment): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $assignment);
    }

    public function delete(User|Admin $user, Assignment $assignment): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.delete', $assignment);
    }
}
