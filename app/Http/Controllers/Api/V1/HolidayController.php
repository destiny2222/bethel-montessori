<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHolidayRequest;
use App\Http\Resources\HolidayResource;
use App\Models\Holiday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class HolidayController extends Controller
{
    /**
     * Display a paginated listing of holidays in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Holiday::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $holidays = Holiday::query()
            ->accessibleBy($request->user())
            ->orderBy('start_date')
            ->paginate($perPage);

        return $this->successResponse(
            HolidayResource::collection($holidays),
            'Holidays retrieved successfully.',
        );
    }

    /**
     * Store a newly created holiday.
     */
    public function store(StoreHolidayRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [Holiday::class, $branchId]);

        $holiday = Holiday::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new HolidayResource($holiday),
            'Holiday created successfully.',
            201,
        );
    }

    /**
     * Display the specified holiday.
     */
    public function show(Holiday $holiday): JsonResponse
    {
        Gate::authorize('view', $holiday);

        return $this->successResponse(
            new HolidayResource($holiday),
            'Holiday retrieved successfully.',
        );
    }

    /**
     * Update the specified holiday.
     */
    public function update(StoreHolidayRequest $request, Holiday $holiday): JsonResponse
    {
        Gate::authorize('update', $holiday);

        $holiday->update($request->validated());

        return $this->successResponse(
            new HolidayResource($holiday->fresh()),
            'Holiday updated successfully.',
        );
    }

    /**
     * Remove the specified holiday.
     */
    public function destroy(Holiday $holiday): JsonResponse
    {
        Gate::authorize('delete', $holiday);

        $holiday->delete();

        return $this->successResponse(null, 'Holiday deleted successfully.');
    }
}
