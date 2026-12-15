<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ExamType;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class ExamTypePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.view');
    }

    public function view(User|Admin $user, ExamType $examType): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.view', $examType);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.create') || $this->hasPermission($user, 'exams.manage');
    }

    public function update(User|Admin $user, ExamType $examType): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.update', $examType)
            || $this->canPerformOnBranchResource($user, 'exams.manage', $examType);
    }

    public function delete(User|Admin $user, ExamType $examType): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.delete', $examType);
    }
}
