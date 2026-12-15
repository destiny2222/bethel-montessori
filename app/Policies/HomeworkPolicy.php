<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Homework;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class HomeworkPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.view');
    }

    public function view(User|Admin $user, Homework $homework): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.view', $homework);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.create');
    }

    public function update(User|Admin $user, Homework $homework): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $homework);
    }

    public function delete(User|Admin $user, Homework $homework): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.delete', $homework);
    }

    public function submit(User|Admin $user, Homework $homework): bool
    {
        if (! $this->belongsToUserBranch($user, $homework)) {
            return false;
        }

        return $this->hasPermission($user, 'teaching.view');
    }

    public function evaluate(User|Admin $user, Homework $homework): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $homework);
    }
}
