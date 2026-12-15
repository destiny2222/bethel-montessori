<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User|Admin
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource;
        $roles = method_exists($user, 'getRoleNames') ? $user->getRoleNames()->values()->all() : [];

        if ($user instanceof Admin && $user->role && ! in_array($user->role, $roles, true)) {
            $roles[] = $user->role;
        }

        $permissions = method_exists($user, 'getAllPermissions')
            ? $user->getAllPermissions()->pluck('name')->values()->all()
            : [];

        $currentBranch = app()->bound('current_branch')
            ? app('current_branch')
            : $user->currentBranch;

        return [
            'id' => $user->id,
            'account_type' => $user instanceof Admin ? 'admin' : 'user',
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user instanceof Admin ? $user->image : $user->avatar,
            'is_active' => (bool) $user->is_active,
            'is_super_admin' => method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : false,
            'branch_id' => $currentBranch?->id ?? $user->branch_id,
            'current_branch' => $currentBranch ? (new BranchResource($currentBranch))->resolve($request) : null,
            'accessible_branches' => method_exists($user, 'accessibleBranches')
                ? BranchResource::collection($user->accessibleBranches())->resolve($request)
                : [],
            'roles' => $roles,
            'permissions' => $permissions,
            'email_verified_at' => $user->email_verified_at?->toISOString(),
            'created_at' => $user->created_at?->toISOString(),
            'updated_at' => $user->updated_at?->toISOString(),
        ];
    }
}
