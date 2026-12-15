<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\StoreTopicRequest;
use App\Http\Resources\TopicResource;
use App\Models\Admin;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TopicController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Topic::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Topic::query()->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('lesson_id')) {
            $query->where('lesson_id', $request->string('lesson_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $topics = $query->latest()->paginate($perPage);

        return $this->successResponse(
            TopicResource::collection($topics),
            'Topics retrieved successfully.',
        );
    }

    public function store(StoreTopicRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $topic = Topic::query()->create($validated);

        return $this->successResponse(
            new TopicResource($topic),
            'Topic created successfully.',
            201,
        );
    }

    public function show(Topic $topic): JsonResponse
    {
        Gate::authorize('view', $topic);

        return $this->successResponse(
            new TopicResource($topic),
            'Topic retrieved successfully.',
        );
    }

    public function update(Request $request, Topic $topic): JsonResponse
    {
        Gate::authorize('update', $topic);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_completed' => ['sometimes', 'boolean'],
            'completed_at' => ['nullable', 'date'],
        ]);

        $topic->update($validated);

        return $this->successResponse(
            new TopicResource($topic->refresh()),
            'Topic updated successfully.',
        );
    }

    public function destroy(Topic $topic): JsonResponse
    {
        Gate::authorize('delete', $topic);

        $topic->delete();

        return $this->successResponse(null, 'Topic deleted successfully.');
    }
}
