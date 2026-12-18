<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StoreGradeScaleRequest;
use App\Http\Resources\GradeScaleResource;
use App\Models\Admin;
use App\Models\GradeScale;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GradeScaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', GradeScale::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = GradeScale::query()->accessibleBy($user);

        $scales = $query->orderByDesc('min_score')->get();

        return $this->successResponse(
            GradeScaleResource::collection($scales),
            'Grade scales retrieved successfully.',
        );
    }

    public function store(StoreGradeScaleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $scale = GradeScale::query()->create($validated);

        return $this->successResponse(
            new GradeScaleResource($scale),
            'Grade scale created successfully.',
            201,
        );
    }

    public function destroy(GradeScale $grade_scale): JsonResponse
    {
        Gate::authorize('delete', $grade_scale);

        $grade_scale->delete();

        return $this->successResponse(null, 'Grade scale deleted successfully.');
    }
}
