<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class StudentAttendancePolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'attendance.view');
    }

    public function view(User|Admin $user, StudentAttendance $studentAttendance): bool
    {
        if (! $this->belongsToUserBranch($user, $studentAttendance)) {
            return false;
        }

        if ($user instanceof User) {
            if ($user->hasRole('student') && $studentAttendance->student?->user_id === $user->id) {
                return true;
            }

            if ($user->hasRole('parent')) {
                return $studentAttendance->student()
                    ->whereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id))
                    ->exists();
            }
        }

        return $this->hasPermission($user, 'attendance.view');
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'attendance.mark')
            || $this->hasPermission($user, 'attendance.create');
    }

    public function update(User|Admin $user, StudentAttendance $studentAttendance): bool
    {
        return $this->canPerformOnBranchResource($user, 'attendance.update', $studentAttendance);
    }

    public function delete(User|Admin $user, StudentAttendance $studentAttendance): bool
    {
        return $this->canPerformOnBranchResource($user, 'attendance.delete', $studentAttendance);
    }
}
