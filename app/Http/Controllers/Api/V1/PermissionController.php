<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    /**
     * List every assignable permission, grouped by module (the prefix before the dot).
     */
    public function index(): JsonResponse
    {
        Gate::authorize('roles.manage');

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name');

        return $this->successResponse(
            [
                'permissions' => $permissions->values()->all(),
                'grouped' => $permissions
                    ->groupBy(fn (string $name): string => Str::before($name, '.'))
                    ->map(fn ($names) => $names->values()->all())
                    ->all(),
            ],
            'Permissions retrieved successfully.',
        );
    }
}
