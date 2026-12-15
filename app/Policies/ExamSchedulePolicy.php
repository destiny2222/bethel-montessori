<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ExamSchedule;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class ExamSchedulePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.view');
    }

    public function view(User|Admin $user, ExamSchedule $examSchedule): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.view', $examSchedule);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.create') || $this->hasPermission($user, 'exams.manage');
    }

    public function update(User|Admin $user, ExamSchedule $examSchedule): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.update', $examSchedule)
            || $this->canPerformOnBranchResource($user, 'exams.manage', $examSchedule);
    }

    public function delete(User|Admin $user, ExamSchedule $examSchedule): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.delete', $examSchedule);
    }
}
