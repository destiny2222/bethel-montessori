<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeMasterRequest;
use App\Http\Resources\FeeMasterResource;
use App\Models\FeeMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FeeMasterController extends Controller
{
    /**
     * Display a paginated listing of fee masters in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FeeMaster::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $feeMasters = FeeMaster::query()
            ->accessibleBy($request->user())
            ->with(['feeGroup', 'feeType'])
            ->latest()
            ->paginate($perPage);

        return $this->successResponse(
            FeeMasterResource::collection($feeMasters),
            'Fee masters retrieved successfully.',
        );
    }

    /**
     * Store a newly created fee master.
     */
    public function store(StoreFeeMasterRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeMaster::class, $branchId]);

        $feeMaster = FeeMaster::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new FeeMasterResource($feeMaster->load(['feeGroup', 'feeType'])),
            'Fee master created successfully.',
            201,
        );
    }

    /**
     * Display the specified fee master.
     */
    public function show(FeeMaster $feeMaster): JsonResponse
    {
        Gate::authorize('view', $feeMaster);

        return $this->successResponse(
            new FeeMasterResource($feeMaster->load(['feeGroup', 'feeType'])),
            'Fee master retrieved successfully.',
        );
    }

    /**
     * Update the specified fee master.
     */
    public function update(StoreFeeMasterRequest $request, FeeMaster $feeMaster): JsonResponse
    {
        Gate::authorize('update', $feeMaster);

        $feeMaster->update($request->validated());

        return $this->successResponse(
            new FeeMasterResource($feeMaster->fresh(['feeGroup', 'feeType'])),
            'Fee master updated successfully.',
        );
    }

    /**
     * Remove the specified fee master.
     */
    public function destroy(FeeMaster $feeMaster): JsonResponse
    {
        Gate::authorize('delete', $feeMaster);

        $feeMaster->delete();

        return $this->successResponse(null, 'Fee master deleted successfully.');
    }
}
