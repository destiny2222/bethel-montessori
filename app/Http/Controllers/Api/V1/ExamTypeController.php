<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StoreExamTypeRequest;
use App\Http\Resources\ExamTypeResource;
use App\Models\Admin;
use App\Models\ExamType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ExamType::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = ExamType::query()->accessibleBy($user);

        $types = $query->orderBy('name')->get();

        return $this->successResponse(
            ExamTypeResource::collection($types),
            'Exam types retrieved successfully.',
        );
    }

    public function store(StoreExamTypeRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $examType = ExamType::query()->create($validated);

        return $this->successResponse(
            new ExamTypeResource($examType),
            'Exam type created successfully.',
            201,
        );
    }

    public function destroy(ExamType $exam_type): JsonResponse
    {
        Gate::authorize('delete', $exam_type);

        $exam_type->delete();

        return $this->successResponse(null, 'Exam type deleted successfully.');
    }
}
