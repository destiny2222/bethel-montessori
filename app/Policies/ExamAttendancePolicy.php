<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ExamAttendance;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class ExamAttendancePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.view');
    }

    public function view(User|Admin $user, ExamAttendance $examAttendance): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.view', $examAttendance);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'attendance.mark') || $this->hasPermission($user, 'exams.manage');
    }

    public function delete(User|Admin $user, ExamAttendance $examAttendance): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.manage', $examAttendance)
            || $this->canPerformOnBranchResource($user, 'attendance.delete', $examAttendance);
    }
}
