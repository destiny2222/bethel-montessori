<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ClassRoutine;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class ClassRoutinePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.view');
    }

    public function view(User|Admin $user, ClassRoutine $classRoutine): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.view', $classRoutine);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.create');
    }

    public function update(User|Admin $user, ClassRoutine $classRoutine): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.update', $classRoutine);
    }

    public function delete(User|Admin $user, ClassRoutine $classRoutine): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.delete', $classRoutine);
    }
}
