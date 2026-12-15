<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeTypeRequest;
use App\Http\Resources\FeeTypeResource;
use App\Models\FeeType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class FeeTypeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', FeeType::class);

        $feeTypes = FeeType::query()->with('feeGroup')->latest()->paginate(25);

        return FeeTypeResource::collection($feeTypes);
    }

    public function store(StoreFeeTypeRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeType::class, $branchId]);

        $feeType = FeeType::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new FeeTypeResource($feeType->load('feeGroup')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(FeeType $feeType): FeeTypeResource
    {
        Gate::authorize('view', $feeType);

        return new FeeTypeResource($feeType->load('feeGroup'));
    }

    public function update(StoreFeeTypeRequest $request, FeeType $feeType): FeeTypeResource
    {
        Gate::authorize('update', $feeType);

        $feeType->update($request->validated());

        return new FeeTypeResource($feeType->fresh('feeGroup'));
    }

    public function destroy(FeeType $feeType): JsonResponse
    {
        Gate::authorize('delete', $feeType);

        $feeType->delete();

        return response()->json(['message' => 'Fee type deleted successfully.']);
    }
}
