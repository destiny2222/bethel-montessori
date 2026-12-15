<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Syllabus;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class SyllabusPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.view');
    }

    public function view(User|Admin $user, Syllabus $syllabus): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.view', $syllabus);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.create');
    }

    public function update(User|Admin $user, Syllabus $syllabus): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $syllabus);
    }

    public function delete(User|Admin $user, Syllabus $syllabus): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.delete', $syllabus);
    }
}
