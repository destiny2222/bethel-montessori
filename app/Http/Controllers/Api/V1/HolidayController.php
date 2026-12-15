<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHolidayRequest;
use App\Http\Resources\HolidayResource;
use App\Models\Holiday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class HolidayController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Holiday::class);

        $holidays = Holiday::query()->orderBy('start_date')->paginate(25);

        return HolidayResource::collection($holidays);
    }

    public function store(StoreHolidayRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        Gate::authorize('create', [Holiday::class, $branchId]);

        $holiday = Holiday::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new HolidayResource($holiday))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Holiday $holiday): HolidayResource
    {
        Gate::authorize('view', $holiday);

        return new HolidayResource($holiday);
    }

    public function update(StoreHolidayRequest $request, Holiday $holiday): HolidayResource
    {
        Gate::authorize('update', $holiday);

        $holiday->update($request->validated());

        return new HolidayResource($holiday->fresh());
    }

    public function destroy(Holiday $holiday): JsonResponse
    {
        Gate::authorize('delete', $holiday);

        $holiday->delete();

        return response()->json(['message' => 'Holiday deleted successfully.']);
    }
}
