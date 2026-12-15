<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\StoreLessonPlanRequest;
use App\Http\Resources\LessonPlanResource;
use App\Models\Admin;
use App\Models\LessonPlan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LessonPlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', LessonPlan::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = LessonPlan::query()->with(['lesson', 'topic'])->forBranch();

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

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->string('subject_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $lessonPlans = $query->orderByDesc('lesson_date')->paginate($perPage);

        return $this->successResponse(
            LessonPlanResource::collection($lessonPlans),
            'Lesson plans retrieved successfully.',
        );
    }

    public function store(StoreLessonPlanRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $lessonPlan = LessonPlan::query()->create($validated);

        return $this->successResponse(
            new LessonPlanResource($lessonPlan->load(['lesson', 'topic'])),
            'Lesson plan created successfully.',
            201,
        );
    }

    public function show(LessonPlan $lesson_plan): JsonResponse
    {
        Gate::authorize('view', $lesson_plan);

        return $this->successResponse(
            new LessonPlanResource($lesson_plan->load(['lesson', 'topic'])),
            'Lesson plan retrieved successfully.',
        );
    }

    public function update(Request $request, LessonPlan $lesson_plan): JsonResponse
    {
        Gate::authorize('update', $lesson_plan);

        $validated = $request->validate([
            'lesson_date' => ['sometimes', 'required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'objectives' => ['nullable', 'string', 'max:3000'],
            'teaching_method' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:3000'],
            'status' => ['sometimes', 'string', Rule::in(['planned', 'in_progress', 'completed', 'cancelled'])],
        ]);

        $lesson_plan->update($validated);

        return $this->successResponse(
            new LessonPlanResource($lesson_plan->refresh()->load(['lesson', 'topic'])),
            'Lesson plan updated successfully.',
        );
    }

    public function destroy(LessonPlan $lesson_plan): JsonResponse
    {
        Gate::authorize('delete', $lesson_plan);

        $lesson_plan->delete();

        return $this->successResponse(null, 'Lesson plan deleted successfully.');
    }
}
