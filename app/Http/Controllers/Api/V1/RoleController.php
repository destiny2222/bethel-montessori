<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SystemRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * List all roles with their permissions and assigned user counts.
     */
    public function index(): JsonResponse
    {
        Gate::authorize('roles.manage');

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $this->attachUserCounts(...$roles);

        return $this->successResponse(
            RoleResource::collection($roles),
            'Roles retrieved successfully.',
        );
    }

    /**
     * Create a custom role with an initial set of permissions.
     */
    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = DB::transaction(function () use ($request): Role {
            $role = Role::create(['name' => $request->validated('name'), 'guard_name' => 'web']);
            $role->syncPermissions($request->validated('permissions'));

            AuditLogService::record(
                action: 'role.created',
                auditable: $role,
                newValues: [
                    'name' => $role->name,
                    'permissions' => $request->validated('permissions'),
                ],
            );

            return $role;
        });

        $this->attachUserCounts($role->load('permissions'));

        return $this->successResponse(
            new RoleResource($role),
            'Role created successfully.',
            201,
        );
    }

    /**
     * Display a single role.
     */
    public function show(Role $role): JsonResponse
    {
        Gate::authorize('roles.manage');

        $this->attachUserCounts($role->load('permissions'));

        return $this->successResponse(
            new RoleResource($role),
            'Role retrieved successfully.',
        );
    }

    /**
     * Rename a custom role and/or replace a role's permissions.
     */
    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        if ($role->name === SystemRole::SuperAdmin->value) {
            return $this->errorResponse('The super_admin role always has every permission and cannot be modified.', 422);
        }

        $newName = $request->validated('name');

        if ($newName !== null && $newName !== $role->name && SystemRole::isSystemRole($role->name)) {
            return $this->errorResponse('System roles cannot be renamed.', 422);
        }

        DB::transaction(function () use ($request, $role, $newName): void {
            $oldValues = [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            ];

            if ($newName !== null) {
                $role->update(['name' => $newName]);
            }

            if ($request->has('permissions')) {
                $role->syncPermissions($request->validated('permissions'));
            }

            AuditLogService::record(
                action: 'role.updated',
                auditable: $role,
                oldValues: $oldValues,
                newValues: [
                    'name' => $role->name,
                    'permissions' => $role->fresh('permissions')->permissions->pluck('name')->sort()->values()->all(),
                ],
            );
        });

        $role = $role->fresh('permissions');
        $this->attachUserCounts($role);

        return $this->successResponse(
            new RoleResource($role),
            'Role updated successfully.',
        );
    }

    /**
     * Delete a custom role that is no longer assigned to anyone.
     */
    public function destroy(Role $role): JsonResponse
    {
        Gate::authorize('roles.manage');

        if (SystemRole::isSystemRole($role->name)) {
            return $this->errorResponse('System roles cannot be deleted.', 422);
        }

        if ($this->assignmentCounts([$role->id])->get($role->id, 0) > 0) {
            return $this->errorResponse('This role is still assigned to users. Reassign them before deleting it.', 422);
        }

        AuditLogService::record(
            action: 'role.deleted',
            auditable: $role,
            oldValues: [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->values()->all(),
            ],
        );

        $role->delete();

        return $this->successResponse(null, 'Role deleted successfully.');
    }

    /**
     * Set a `users_count` attribute on each role from the role assignment pivot table.
     */
    protected function attachUserCounts(Role ...$roles): void
    {
        $counts = $this->assignmentCounts(array_map(fn (Role $role): int|string => $role->id, $roles));

        foreach ($roles as $role) {
            $role->setAttribute('users_count', (int) $counts->get($role->id, 0));
        }
    }

    /**
     * Count how many models each role is assigned to.
     *
     * @param  array<int, int|string>  $roleIds
     * @return Collection<int|string, int>
     */
    protected function assignmentCounts(array $roleIds): Collection
    {
        $pivotKey = config('permission.column_names.role_pivot_key') ?? 'role_id';

        return DB::table(config('permission.table_names.model_has_roles'))
            ->whereIn($pivotKey, $roleIds)
            ->selectRaw("{$pivotKey} as role_id, count(*) as aggregate")
            ->groupBy('role_id')
            ->pluck('aggregate', 'role_id');
    }
}
