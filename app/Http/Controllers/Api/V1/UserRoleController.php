<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\SyncUserRolesRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UserRoleController extends Controller
{
    /**
     * Replace the roles assigned to a user.
     */
    public function update(SyncUserRolesRequest $request, User $user): JsonResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $oldRoles = $user->getRoleNames()->sort()->values()->all();

            $user->syncRoles($request->validated('roles'));

            AuditLogService::record(
                action: 'user.roles_updated',
                auditable: $user,
                oldValues: ['roles' => $oldRoles],
                newValues: ['roles' => $user->getRoleNames()->sort()->values()->all()],
                branchId: $user->branch_id,
            );
        });

        return $this->successResponse(
            new UserResource($user->fresh()),
            'User roles updated successfully.',
        );
    }
}
