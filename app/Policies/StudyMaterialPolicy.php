<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\StudyMaterial;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class StudyMaterialPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.view');
    }

    public function view(User|Admin $user, StudyMaterial $studyMaterial): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.view', $studyMaterial);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.create');
    }

    public function update(User|Admin $user, StudyMaterial $studyMaterial): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $studyMaterial);
    }

    public function delete(User|Admin $user, StudyMaterial $studyMaterial): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.delete', $studyMaterial);
    }
}
