<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\OnlineExam;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class OnlineExamPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.view') || $this->hasPermission($user, 'online_exams.take');
    }

    public function view(User|Admin $user, OnlineExam $onlineExam): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.view', $onlineExam)
            || $this->canPerformOnBranchResource($user, 'online_exams.take', $onlineExam);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'exams.create') || $this->hasPermission($user, 'marks.enter');
    }

    public function update(User|Admin $user, OnlineExam $onlineExam): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.update', $onlineExam)
            || $this->canPerformOnBranchResource($user, 'marks.enter', $onlineExam);
    }

    public function delete(User|Admin $user, OnlineExam $onlineExam): bool
    {
        return $this->canPerformOnBranchResource($user, 'exams.delete', $onlineExam);
    }

    public function take(User|Admin $user, OnlineExam $onlineExam): bool
    {
        return $this->canPerformOnBranchResource($user, 'online_exams.take', $onlineExam);
    }
}
