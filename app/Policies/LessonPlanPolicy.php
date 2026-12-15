<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\LessonPlan;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class LessonPlanPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.view');
    }

    public function view(User|Admin $user, LessonPlan $lessonPlan): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.view', $lessonPlan);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'teaching.create');
    }

    public function update(User|Admin $user, LessonPlan $lessonPlan): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.update', $lessonPlan);
    }

    public function delete(User|Admin $user, LessonPlan $lessonPlan): bool
    {
        return $this->canPerformOnBranchResource($user, 'teaching.delete', $lessonPlan);
    }
}
