<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Section;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class SectionPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.view');
    }

    public function view(User|Admin $user, Section $section): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.view', $section);
    }

    public function create(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'academics.create');
    }

    public function update(User|Admin $user, Section $section): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.update', $section);
    }

    public function delete(User|Admin $user, Section $section): bool
    {
        return $this->canPerformOnBranchResource($user, 'academics.delete', $section);
    }
}
