<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class StaffAttendancePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'attendance.view');
    }

    public function view(User|Admin $user, StaffAttendance $staffAttendance): bool
    {
        return $this->canPerformOnBranchResource($user, 'attendance.view', $staffAttendance);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'attendance.mark')
            || $this->hasPermission($user, 'attendance.create');
    }

    public function update(User|Admin $user, StaffAttendance $staffAttendance): bool
    {
        return $this->canPerformOnBranchResource($user, 'attendance.update', $staffAttendance);
    }

    public function delete(User|Admin $user, StaffAttendance $staffAttendance): bool
    {
        return $this->canPerformOnBranchResource($user, 'attendance.delete', $staffAttendance);
    }
}
