<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Question;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class QuestionPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.view') || $this->hasPermission($user, 'marks.enter');
    }

    public function view(User|Admin $user, Question $question): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.view', $question);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.create') || $this->hasPermission($user, 'marks.enter');
    }

    public function update(User|Admin $user, Question $question): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.update', $question)
            || $this->canPerformOnBranchResource($user, 'marks.enter', $question);
    }

    public function delete(User|Admin $user, Question $question): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.delete', $question);
    }
}
