<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeGroupRequest;
use App\Http\Resources\FeeGroupResource;
use App\Models\FeeGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class FeeGroupController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', FeeGroup::class);

        $feeGroups = FeeGroup::query()->with('feeTypes')->latest()->paginate(25);

        return FeeGroupResource::collection($feeGroups);
    }

    public function store(StoreFeeGroupRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeGroup::class, $branchId]);

        $feeGroup = FeeGroup::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new FeeGroupResource($feeGroup))
            ->response()
            ->setStatusCode(201);
    }

    public function show(FeeGroup $feeGroup): FeeGroupResource
    {
        Gate::authorize('view', $feeGroup);

        return new FeeGroupResource($feeGroup->load('feeTypes'));
    }

    public function update(StoreFeeGroupRequest $request, FeeGroup $feeGroup): FeeGroupResource
    {
        Gate::authorize('update', $feeGroup);

        $feeGroup->update($request->validated());

        return new FeeGroupResource($feeGroup->fresh('feeTypes'));
    }

    public function destroy(FeeGroup $feeGroup): JsonResponse
    {
        Gate::authorize('delete', $feeGroup);

        $feeGroup->delete();

        return response()->json(['message' => 'Fee group deleted successfully.']);
    }
}
