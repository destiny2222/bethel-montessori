<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    /**
     * Record a sensitive action in the audit log.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        string $action,
        ?Model $auditable = null,
        ?Authenticatable $actor = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $branchId = null,
    ): AuditLog {
        $actor ??= auth()->user();
        $resolvedBranchId = $branchId
            ?? ($auditable?->getAttribute('branch_id'))
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $actor?->branch_id);

        return AuditLog::query()->create([
            'branch_id' => $resolvedBranchId,
            'actor_type' => $actor ? $actor::class : null,
            'actor_id' => $actor ? (string) $actor->getAuthIdentifier() : null,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable ? (string) $auditable->getKey() : null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
