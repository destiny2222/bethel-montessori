<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use App\Policies\Concerns\HandlesBranchAuthorization;

class AuditLogPolicy
{
    use HandlesBranchAuthorization;

    public function viewAny(User|Admin $user): bool
    {
        return $this->hasPermission($user, 'settings.manage')
            || $this->hasPermission($user, 'reports.view');
    }

    public function view(User|Admin $user, AuditLog $auditLog): bool
    {
        return $this->canPerformOnBranchResource($user, 'settings.manage', $auditLog)
            || $this->canPerformOnBranchResource($user, 'reports.view', $auditLog);
    }
}
