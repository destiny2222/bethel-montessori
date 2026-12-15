<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeDiscountRequest;
use App\Http\Resources\FeeDiscountResource;
use App\Models\FeeDiscount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class FeeDiscountController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', FeeDiscount::class);

        $feeDiscounts = FeeDiscount::query()->latest()->paginate(25);

        return FeeDiscountResource::collection($feeDiscounts);
    }

    public function store(StoreFeeDiscountRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeDiscount::class, $branchId]);

        $feeDiscount = FeeDiscount::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new FeeDiscountResource($feeDiscount))
            ->response()
            ->setStatusCode(201);
    }

    public function show(FeeDiscount $feeDiscount): FeeDiscountResource
    {
        Gate::authorize('view', $feeDiscount);

        return new FeeDiscountResource($feeDiscount);
    }

    public function update(StoreFeeDiscountRequest $request, FeeDiscount $feeDiscount): FeeDiscountResource
    {
        Gate::authorize('update', $feeDiscount);

        $feeDiscount->update($request->validated());

        return new FeeDiscountResource($feeDiscount->fresh());
    }

    public function destroy(FeeDiscount $feeDiscount): JsonResponse
    {
        Gate::authorize('delete', $feeDiscount);

        $feeDiscount->delete();

        return response()->json(['message' => 'Fee discount deleted successfully.']);
    }
}
