<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Student;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class StudentPolicy
{
    use HandlesBranchAuthorization;

    /**
     * Determine whether the user can view any students.
     */
    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'students.view');
    }

    /**
     * Determine whether the user can view a specific student.
     */
    public function view(User|Admin $user, Student $student): bool
    {
        if (! $this->belongsToUserBranch($user, $student)) {
            return false;
        }

        if ($user instanceof User) {
            if ($user->hasRole('student') && $student->user_id === $user->id) {
                return true;
            }

            if ($user->hasRole('parent')) {
                return $student->guardians()->where('guardians.user_id', $user->id)->exists();
            }
        }

        return $this->hasPermission($user, 'students.view');
    }

    /**
     * Determine whether the user can create students.
     */
    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'students.create');
    }

    /**
     * Determine whether the user can update a specific student.
     */
    public function update(User|Admin $user, Student $student): bool
    {
        return $this->canPerformOnBranchResource($user, 'students.update', $student);
    }

    /**
     * Determine whether the user can delete a specific student.
     */
    public function delete(User|Admin $user, Student $student): bool
    {
        return $this->canPerformOnBranchResource($user, 'students.delete', $student);
    }

    /**
     * Determine whether the user can promote a specific student.
     */
    public function promote(User|Admin $user, Student $student): bool
    {
        return $this->canPerformOnBranchResource($user, 'students.promote', $student);
    }
}
