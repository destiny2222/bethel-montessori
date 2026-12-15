<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreSubjectRequest;
use App\Http\Requests\Academic\UpdateSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Admin;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class SubjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Subject::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Subject::query()->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $subjects = $query->orderBy('name')->paginate($perPage);

        return $this->successResponse(
            SubjectResource::collection($subjects),
            'Subjects retrieved successfully.',
        );
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $classIds = Arr::pull($validated, 'class_ids', []);

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $subject = Subject::query()->create($validated);

        if ($classIds !== []) {
            $subject->classes()->sync($classIds);
        }

        return $this->successResponse(
            new SubjectResource($subject),
            'Subject created successfully.',
            201,
        );
    }

    public function show(Subject $subject): JsonResponse
    {
        Gate::authorize('view', $subject);

        return $this->successResponse(
            new SubjectResource($subject),
            'Subject retrieved successfully.',
        );
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        $validated = $request->validated();
        $hasClasses = array_key_exists('class_ids', $validated);
        $classIds = Arr::pull($validated, 'class_ids', []);

        $subject->update($validated);

        if ($hasClasses) {
            $subject->classes()->sync($classIds ?? []);
        }

        return $this->successResponse(
            new SubjectResource($subject->refresh()),
            'Subject updated successfully.',
        );
    }

    public function destroy(Subject $subject): JsonResponse
    {
        Gate::authorize('delete', $subject);

        $subject->delete();

        return $this->successResponse(null, 'Subject deleted successfully.');
    }
}
