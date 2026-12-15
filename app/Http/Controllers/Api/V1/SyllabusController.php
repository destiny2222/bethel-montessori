<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\StoreSyllabusRequest;
use App\Http\Resources\SyllabusResource;
use App\Models\Admin;
use App\Models\Syllabus;
use App\Models\User;
use App\Services\TeachingFileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class SyllabusController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Syllabus::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Syllabus::query()->forBranch();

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
        $syllabi = $query->latest()->paginate($perPage);

        return $this->successResponse(
            SyllabusResource::collection($syllabi),
            'Syllabi retrieved successfully.',
        );
    }

    public function store(
        StoreSyllabusRequest $request,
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
                $fileStorage->store($request->file('file'), 'syllabi'),
            );
        }

        $syllabus = Syllabus::query()->create($validated);

        return $this->successResponse(
            new SyllabusResource($syllabus),
            'Syllabus created successfully.',
            201,
        );
    }

    public function show(Syllabus $syllabus): JsonResponse
    {
        Gate::authorize('view', $syllabus);

        return $this->successResponse(
            new SyllabusResource($syllabus),
            'Syllabus retrieved successfully.',
        );
    }

    public function destroy(Syllabus $syllabus, TeachingFileStorageService $fileStorage): JsonResponse
    {
        Gate::authorize('delete', $syllabus);

        $fileStorage->delete($syllabus->file_path);
        $syllabus->delete();

        return $this->successResponse(null, 'Syllabus deleted successfully.');
    }
}
