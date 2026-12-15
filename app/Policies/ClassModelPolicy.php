<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ClassModel;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class ClassModelPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.view');
    }

    public function view(User|Admin $user, ClassModel $classModel): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.view', $classModel);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.create');
    }

    public function update(User|Admin $user, ClassModel $classModel): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.update', $classModel);
    }

    public function delete(User|Admin $user, ClassModel $classModel): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.delete', $classModel);
    }
}
