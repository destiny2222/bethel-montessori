<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Topic;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class TopicPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.view');
    }

    public function view(User|Admin $user, Topic $topic): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.view', $topic);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.create');
    }

    public function update(User|Admin $user, Topic $topic): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $topic);
    }

    public function delete(User|Admin $user, Topic $topic): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.delete', $topic);
    }
}
