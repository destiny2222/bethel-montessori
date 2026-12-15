<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Classroom;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class ClassroomPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.view');
    }

    public function view(User|Admin $user, Classroom $classroom): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.view', $classroom);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.create');
    }

    public function update(User|Admin $user, Classroom $classroom): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.update', $classroom);
    }

    public function delete(User|Admin $user, Classroom $classroom): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.delete', $classroom);
    }
}
