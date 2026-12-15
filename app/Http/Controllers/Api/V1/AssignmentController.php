<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\StoreAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\User;
use App\Services\TeachingFileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class AssignmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Assignment::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Assignment::query()->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $assignments = $query->latest()->paginate($perPage);

        return $this->successResponse(
            AssignmentResource::collection($assignments),
            'Assignments retrieved successfully.',
        );
    }

    public function store(
        StoreAssignmentRequest $request,
        TeachingFileStorageService $fileStorage,
    ): JsonResponse {
        $validated = $request->validated();
        Arr::pull($validated, 'file');

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        if ($request->hasFile('file')) {
            $validated = array_merge(
                $validated,
                $fileStorage->store($request->file('file'), 'assignments'),
            );
        }

        $assignment = Assignment::query()->create($validated);

        return $this->successResponse(
            new AssignmentResource($assignment),
            'Assignment created successfully.',
            201,
        );
    }

    public function show(Assignment $assignment): JsonResponse
    {
        Gate::authorize('view', $assignment);

        return $this->successResponse(
            new AssignmentResource($assignment),
            'Assignment retrieved successfully.',
        );
    }

    public function destroy(Assignment $assignment, TeachingFileStorageService $fileStorage): JsonResponse
    {
        Gate::authorize('delete', $assignment);

        $fileStorage->delete($assignment->file_path);
        $assignment->delete();

        return $this->successResponse(null, 'Assignment deleted successfully.');
    }
}
