<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\EnrollmentApplication;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class EnrollmentApplicationPolicy
{
    use HandlesBranchAuthorization;

    /**
     * Determine whether the user can view any enrollment applications.
     */
    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'enrollment.view');
    }

    /**
     * Determine whether the user can view a specific enrollment application.
     */
    public function view(User|Admin $user, EnrollmentApplication $enrollment): bool
    {
        return $this->canPerformOnBranchResource($user, 'enrollment.view', $enrollment);
    }

    /**
     * Determine whether the user can review (accept/reject) a specific enrollment application.
     */
    public function review(User|Admin $user, EnrollmentApplication $enrollment): bool
    {
        return $this->canPerformOnBranchResource($user, 'enrollment.review', $enrollment);
    }

    /**
     * Determine whether the user can delete a specific enrollment application.
     */
    public function delete(User|Admin $user, EnrollmentApplication $enrollment): bool
    {
        return $this->canPerformOnBranchResource($user, 'enrollment.delete', $enrollment);
    }
}
