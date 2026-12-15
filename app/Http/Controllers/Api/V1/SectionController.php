<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreSectionRequest;
use App\Http\Requests\Academic\UpdateSectionRequest;
use App\Http\Resources\SectionResource;
use App\Models\Admin;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Section::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Section::query()->with(['classModel', 'classTeacher'])->forBranch();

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
        $sections = $query->orderBy('name')->paginate($perPage);

        return $this->successResponse(
            SectionResource::collection($sections),
            'Sections retrieved successfully.',
        );
    }

    public function store(StoreSectionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $section = Section::query()->create($validated);

        return $this->successResponse(
            new SectionResource($section->load(['classModel', 'classTeacher'])),
            'Section created successfully.',
            201,
        );
    }

    public function show(Section $section): JsonResponse
    {
        Gate::authorize('view', $section);

        return $this->successResponse(
            new SectionResource($section->load(['classModel', 'classTeacher'])),
            'Section retrieved successfully.',
        );
    }

    public function update(UpdateSectionRequest $request, Section $section): JsonResponse
    {
        $section->update($request->validated());

        return $this->successResponse(
            new SectionResource($section->refresh()->load(['classModel', 'classTeacher'])),
            'Section updated successfully.',
        );
    }

    public function destroy(Section $section): JsonResponse
    {
        Gate::authorize('delete', $section);

        $section->delete();

        return $this->successResponse(null, 'Section deleted successfully.');
    }
}
