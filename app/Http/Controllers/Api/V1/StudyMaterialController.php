<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\StoreStudyMaterialRequest;
use App\Http\Resources\StudyMaterialResource;
use App\Models\Admin;
use App\Models\StudyMaterial;
use App\Models\User;
use App\Services\TeachingFileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudyMaterialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', StudyMaterial::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = StudyMaterial::query()->forBranch();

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
        $materials = $query->latest()->paginate($perPage);

        return $this->successResponse(
            StudyMaterialResource::collection($materials),
            'Study materials retrieved successfully.',
        );
    }

    public function store(
        StoreStudyMaterialRequest $request,
        TeachingFileStorageService $fileStorage,
    ): JsonResponse {
        $validated = $request->validated();
        Arr::pull($validated, 'file');

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;
        $validated['uploaded_by'] = $request->user()?->id;

        $fileMetadata = $fileStorage->store($request->file('file'), 'study-materials');
        $material = StudyMaterial::query()->create(array_merge($validated, $fileMetadata));

        return $this->successResponse(
            new StudyMaterialResource($material),
            'Study material uploaded successfully.',
            201,
        );
    }

    public function show(StudyMaterial $study_material): JsonResponse
    {
        Gate::authorize('view', $study_material);

        return $this->successResponse(
            new StudyMaterialResource($study_material),
            'Study material retrieved successfully.',
        );
    }

    /**
     * Download the study material via temporary signed URL.
     */
    public function download(Request $request, StudyMaterial $study_material): StreamedResponse|JsonResponse
    {
        if (! $request->hasValidSignature()) {
            return $this->errorResponse('Invalid or expired download link.', 403);
        }

        if (! Storage::disk('private')->exists($study_material->file_path)) {
            return $this->errorResponse('File not found on storage disk.', 404);
        }

        return Storage::disk('private')->download(
            $study_material->file_path,
            $study_material->original_filename,
        );
    }

    public function destroy(StudyMaterial $study_material, TeachingFileStorageService $fileStorage): JsonResponse
    {
        Gate::authorize('delete', $study_material);

        $fileStorage->delete($study_material->file_path);
        $study_material->delete();

        return $this->successResponse(null, 'Study material deleted successfully.');
    }
}
