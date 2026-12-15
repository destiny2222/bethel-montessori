<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\StoreLessonRequest;
use App\Http\Resources\LessonResource;
use App\Models\Admin;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LessonController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Lesson::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Lesson::query()->with('topics')->forBranch();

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
        $lessons = $query->latest()->paginate($perPage);

        return $this->successResponse(
            LessonResource::collection($lessons),
            'Lessons retrieved successfully.',
        );
    }

    public function store(StoreLessonRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $lesson = Lesson::query()->create($validated);

        return $this->successResponse(
            new LessonResource($lesson->load('topics')),
            'Lesson created successfully.',
            201,
        );
    }

    public function show(Lesson $lesson): JsonResponse
    {
        Gate::authorize('view', $lesson);

        return $this->successResponse(
            new LessonResource($lesson->load('topics')),
            'Lesson retrieved successfully.',
        );
    }

    public function update(Request $request, Lesson $lesson): JsonResponse
    {
        Gate::authorize('update', $lesson);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $lesson->update($validated);

        return $this->successResponse(
            new LessonResource($lesson->refresh()->load('topics')),
            'Lesson updated successfully.',
        );
    }

    public function destroy(Lesson $lesson): JsonResponse
    {
        Gate::authorize('delete', $lesson);

        $lesson->delete();

        return $this->successResponse(null, 'Lesson deleted successfully.');
    }
}
