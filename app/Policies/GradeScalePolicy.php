<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\GradeScale;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class GradeScalePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.view');
    }

    public function view(User|Admin $user, GradeScale $gradeScale): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.view', $gradeScale);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.create') || $this->hasPermission($user, 'exams.manage');
    }

    public function update(User|Admin $user, GradeScale $gradeScale): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.update', $gradeScale)
            || $this->canPerformOnBranchResource($user, 'exams.manage', $gradeScale);
    }

    public function delete(User|Admin $user, GradeScale $gradeScale): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.delete', $gradeScale);
    }
}
