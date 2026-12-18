<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeDiscountRequest;
use App\Http\Resources\FeeDiscountResource;
use App\Models\FeeDiscount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FeeDiscountController extends Controller
{
    /**
     * Display a paginated listing of fee discounts in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FeeDiscount::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $feeDiscounts = FeeDiscount::query()
            ->accessibleBy($request->user())
            ->latest()
            ->paginate($perPage);

        return $this->successResponse(
            FeeDiscountResource::collection($feeDiscounts),
            'Fee discounts retrieved successfully.',
        );
    }

    /**
     * Store a newly created fee discount.
     */
    public function store(StoreFeeDiscountRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeDiscount::class, $branchId]);

        $feeDiscount = FeeDiscount::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new FeeDiscountResource($feeDiscount),
            'Fee discount created successfully.',
            201,
        );
    }

    /**
     * Display the specified fee discount.
     */
    public function show(FeeDiscount $feeDiscount): JsonResponse
    {
        Gate::authorize('view', $feeDiscount);

        return $this->successResponse(
            new FeeDiscountResource($feeDiscount),
            'Fee discount retrieved successfully.',
        );
    }

    /**
     * Update the specified fee discount.
     */
    public function update(StoreFeeDiscountRequest $request, FeeDiscount $feeDiscount): JsonResponse
    {
        Gate::authorize('update', $feeDiscount);

        $feeDiscount->update($request->validated());

        return $this->successResponse(
            new FeeDiscountResource($feeDiscount->fresh()),
            'Fee discount updated successfully.',
        );
    }

    /**
     * Remove the specified fee discount.
     */
    public function destroy(FeeDiscount $feeDiscount): JsonResponse
    {
        Gate::authorize('delete', $feeDiscount);

        $feeDiscount->delete();

        return $this->successResponse(null, 'Fee discount deleted successfully.');
    }
}
