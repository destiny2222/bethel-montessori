<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeGroupRequest;
use App\Http\Resources\FeeGroupResource;
use App\Models\FeeGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FeeGroupController extends Controller
{
    /**
     * Display a paginated listing of fee groups in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FeeGroup::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $feeGroups = FeeGroup::query()
            ->accessibleBy($request->user())
            ->with('feeTypes')
            ->latest()
            ->paginate($perPage);

        return $this->successResponse(
            FeeGroupResource::collection($feeGroups),
            'Fee groups retrieved successfully.',
        );
    }

    /**
     * Store a newly created fee group.
     */
    public function store(StoreFeeGroupRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeGroup::class, $branchId]);

        $feeGroup = FeeGroup::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new FeeGroupResource($feeGroup),
            'Fee group created successfully.',
            201,
        );
    }

    /**
     * Display the specified fee group.
     */
    public function show(FeeGroup $feeGroup): JsonResponse
    {
        Gate::authorize('view', $feeGroup);

        return $this->successResponse(
            new FeeGroupResource($feeGroup->load('feeTypes')),
            'Fee group retrieved successfully.',
        );
    }

    /**
     * Update the specified fee group.
     */
    public function update(StoreFeeGroupRequest $request, FeeGroup $feeGroup): JsonResponse
    {
        Gate::authorize('update', $feeGroup);

        $feeGroup->update($request->validated());

        return $this->successResponse(
            new FeeGroupResource($feeGroup->fresh('feeTypes')),
            'Fee group updated successfully.',
        );
    }

    /**
     * Remove the specified fee group.
     */
    public function destroy(FeeGroup $feeGroup): JsonResponse
    {
        Gate::authorize('delete', $feeGroup);

        $feeGroup->delete();

        return $this->successResponse(null, 'Fee group deleted successfully.');
    }
}
