<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreClassroomRequest;
use App\Http\Requests\Academic\UpdateClassroomRequest;
use App\Http\Resources\ClassroomResource;
use App\Models\Admin;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ClassroomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Classroom::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Classroom::query()->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $classrooms = $query->orderBy('name')->paginate($perPage);

        return $this->successResponse(
            ClassroomResource::collection($classrooms),
            'Classrooms retrieved successfully.',
        );
    }

    public function store(StoreClassroomRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $classroom = Classroom::query()->create($validated);

        return $this->successResponse(
            new ClassroomResource($classroom),
            'Classroom created successfully.',
            201,
        );
    }

    public function show(Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        return $this->successResponse(
            new ClassroomResource($classroom),
            'Classroom retrieved successfully.',
        );
    }

    public function update(UpdateClassroomRequest $request, Classroom $classroom): JsonResponse
    {
        $classroom->update($request->validated());

        return $this->successResponse(
            new ClassroomResource($classroom->refresh()),
            'Classroom updated successfully.',
        );
    }

    public function destroy(Classroom $classroom): JsonResponse
    {
        Gate::authorize('delete', $classroom);

        $classroom->delete();

        return $this->successResponse(null, 'Classroom deleted successfully.');
    }
}
