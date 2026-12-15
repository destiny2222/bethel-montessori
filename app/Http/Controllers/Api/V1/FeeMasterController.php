<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreFeeMasterRequest;
use App\Http\Resources\FeeMasterResource;
use App\Models\FeeMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class FeeMasterController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', FeeMaster::class);

        $feeMasters = FeeMaster::query()
            ->with(['feeGroup', 'feeType'])
            ->latest()
            ->paginate(25);

        return FeeMasterResource::collection($feeMasters);
    }

    public function store(StoreFeeMasterRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [FeeMaster::class, $branchId]);

        $feeMaster = FeeMaster::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new FeeMasterResource($feeMaster->load(['feeGroup', 'feeType'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(FeeMaster $feeMaster): FeeMasterResource
    {
        Gate::authorize('view', $feeMaster);

        return new FeeMasterResource($feeMaster->load(['feeGroup', 'feeType']));
    }

    public function update(StoreFeeMasterRequest $request, FeeMaster $feeMaster): FeeMasterResource
    {
        Gate::authorize('update', $feeMaster);

        $feeMaster->update($request->validated());

        return new FeeMasterResource($feeMaster->fresh(['feeGroup', 'feeType']));
    }

    public function destroy(FeeMaster $feeMaster): JsonResponse
    {
        Gate::authorize('delete', $feeMaster);

        $feeMaster->delete();

        return response()->json(['message' => 'Fee master deleted successfully.']);
    }
}
