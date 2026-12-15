<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreClassRoutineRequest;
use App\Http\Requests\Academic\UpdateClassRoutineRequest;
use App\Http\Resources\ClassRoutineResource;
use App\Models\Admin;
use App\Models\ClassRoutine;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ClassRoutineController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ClassRoutine::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = ClassRoutine::query()
            ->with(['classModel', 'section', 'subject', 'staff', 'classroom'])
            ->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('academic_session_id')) {
            $query->where('academic_session_id', $request->string('academic_session_id')->toString());
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->string('section_id')->toString());
        }

        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', $request->string('day_of_week')->toString());
        }

        $perPage = min(max($request->integer('per_page', 50), 1), 100);
        $routines = $query->orderBy('day_of_week')->orderBy('start_time')->paginate($perPage);

        return $this->successResponse(
            ClassRoutineResource::collection($routines),
            'Class routines retrieved successfully.',
        );
    }

    public function store(StoreClassRoutineRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $routine = ClassRoutine::query()->create($validated);

        return $this->successResponse(
            new ClassRoutineResource($routine->load(['classModel', 'section', 'subject', 'staff', 'classroom'])),
            'Class routine created successfully.',
            201,
        );
    }

    public function show(ClassRoutine $class_routine): JsonResponse
    {
        Gate::authorize('view', $class_routine);

        return $this->successResponse(
            new ClassRoutineResource($class_routine->load(['classModel', 'section', 'subject', 'staff', 'classroom'])),
            'Class routine retrieved successfully.',
        );
    }

    public function update(UpdateClassRoutineRequest $request, ClassRoutine $class_routine): JsonResponse
    {
        $class_routine->update($request->validated());

        return $this->successResponse(
            new ClassRoutineResource($class_routine->refresh()->load(['classModel', 'section', 'subject', 'staff', 'classroom'])),
            'Class routine updated successfully.',
        );
    }

    public function destroy(ClassRoutine $class_routine): JsonResponse
    {
        Gate::authorize('delete', $class_routine);

        $class_routine->delete();

        return $this->successResponse(null, 'Class routine deleted successfully.');
    }
}
