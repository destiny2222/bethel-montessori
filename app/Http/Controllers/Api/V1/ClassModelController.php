<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreClassModelRequest;
use App\Http\Requests\Academic\UpdateClassModelRequest;
use App\Http\Resources\ClassModelResource;
use App\Models\Admin;
use App\Models\ClassModel;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ClassModelController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ClassModel::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = ClassModel::query()->with(['sections', 'subjects'])->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('program')) {
            $query->where('program', $request->string('program')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $classes = $query->orderBy('level')->orderBy('name')->paginate($perPage);

        return $this->successResponse(
            ClassModelResource::collection($classes),
            'Classes retrieved successfully.',
        );
    }

    public function store(StoreClassModelRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $subjectIds = Arr::pull($validated, 'subject_ids', []);

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $classModel = ClassModel::query()->create($validated);

        if ($subjectIds !== []) {
            $classModel->subjects()->sync($subjectIds);
        }

        return $this->successResponse(
            new ClassModelResource($classModel->load(['sections', 'subjects'])),
            'Class created successfully.',
            201,
        );
    }

    public function show(ClassModel $school_class): JsonResponse
    {
        Gate::authorize('view', $school_class);

        return $this->successResponse(
            new ClassModelResource($school_class->load(['sections', 'subjects'])),
            'Class retrieved successfully.',
        );
    }

    public function update(UpdateClassModelRequest $request, ClassModel $school_class): JsonResponse
    {
        $validated = $request->validated();
        $hasSubjects = array_key_exists('subject_ids', $validated);
        $subjectIds = Arr::pull($validated, 'subject_ids', []);

        $school_class->update($validated);

        if ($hasSubjects) {
            $school_class->subjects()->sync($subjectIds ?? []);
        }

        return $this->successResponse(
            new ClassModelResource($school_class->refresh()->load(['sections', 'subjects'])),
            'Class updated successfully.',
        );
    }

    public function destroy(ClassModel $school_class): JsonResponse
    {
        Gate::authorize('delete', $school_class);

        $school_class->delete();

        return $this->successResponse(null, 'Class deleted successfully.');
    }
}
