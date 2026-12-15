<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Exam;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class ExamPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.view');
    }

    public function view(User|Admin $user, Exam $exam): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.view', $exam);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.create') || $this->hasPermission($user, 'exams.manage');
    }

    public function update(User|Admin $user, Exam $exam): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.update', $exam)
            || $this->canPerformOnBranchResource($user, 'exams.manage', $exam);
    }

    public function delete(User|Admin $user, Exam $exam): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.delete', $exam);
    }
}
