<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Mark;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class MarkPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'marks.view') || $this->hasPermission($user, 'exams.view');
    }

    public function view(User|Admin $user, Mark $mark): bool
    {
        if (! $this->belongsToUserBranch($user, $mark)) {
            return false;
        }

        if ($user instanceof User) {
            if ($user->hasRole('student') && $mark->student?->user_id === $user->id) {
                return true;
            }

            if ($user->hasRole('parent')) {
                return $mark->student()
                    ->whereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id))
                    ->exists();
            }
        }

        return $this->hasPermission($user, 'marks.view') || $this->hasPermission($user, 'exams.view');
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'marks.enter');
    }

    public function update(User|Admin $user, Mark $mark): bool
    {
        return $this->canPerformOnBranchResource($user, 'marks.update', $mark)
            || $this->canPerformOnBranchResource($user, 'marks.enter', $mark);
    }
}
