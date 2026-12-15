<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Lesson;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class LessonPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.view');
    }

    public function view(User|Admin $user, Lesson $lesson): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.view', $lesson);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.create');
    }

    public function update(User|Admin $user, Lesson $lesson): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $lesson);
    }

    public function delete(User|Admin $user, Lesson $lesson): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.delete', $lesson);
    }
}
