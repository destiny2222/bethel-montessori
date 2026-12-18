<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeTypeRequest;
use App\Http\Resources\FeeTypeResource;
use App\Models\FeeType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FeeTypeController extends Controller
{
    /**
     * Display a paginated listing of fee types in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FeeType::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $feeTypes = FeeType::query()
            ->accessibleBy($request->user())
            ->with('feeGroup')
            ->latest()
            ->paginate($perPage);

        return $this->successResponse(
            FeeTypeResource::collection($feeTypes),
            'Fee types retrieved successfully.',
        );
    }

    /**
     * Store a newly created fee type.
     */
    public function store(StoreFeeTypeRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeType::class, $branchId]);

        $feeType = FeeType::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new FeeTypeResource($feeType->load('feeGroup')),
            'Fee type created successfully.',
            201,
        );
    }

    /**
     * Display the specified fee type.
     */
    public function show(FeeType $feeType): JsonResponse
    {
        Gate::authorize('view', $feeType);

        return $this->successResponse(
            new FeeTypeResource($feeType->load('feeGroup')),
            'Fee type retrieved successfully.',
        );
    }

    /**
     * Update the specified fee type.
     */
    public function update(StoreFeeTypeRequest $request, FeeType $feeType): JsonResponse
    {
        Gate::authorize('update', $feeType);

        $feeType->update($request->validated());

        return $this->successResponse(
            new FeeTypeResource($feeType->fresh('feeGroup')),
            'Fee type updated successfully.',
        );
    }

    /**
     * Remove the specified fee type.
     */
    public function destroy(FeeType $feeType): JsonResponse
    {
        Gate::authorize('delete', $feeType);

        $feeType->delete();

        return $this->successResponse(null, 'Fee type deleted successfully.');
    }
}
