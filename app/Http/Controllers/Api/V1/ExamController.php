<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StoreExamRequest;
use App\Http\Resources\ExamResource;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Exam::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Exam::query()->with(['examType', 'schedules.subject'])->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('academic_session_id')) {
            $query->where('academic_session_id', $request->string('academic_session_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $exams = $query->latest()->paginate($perPage);

        return $this->successResponse(
            ExamResource::collection($exams),
            'Exams retrieved successfully.',
        );
    }

    public function store(StoreExamRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $exam = Exam::query()->create($validated);

        return $this->successResponse(
            new ExamResource($exam->load(['examType', 'schedules'])),
            'Exam created successfully.',
            201,
        );
    }

    public function show(Exam $exam): JsonResponse
    {
        Gate::authorize('view', $exam);

        return $this->successResponse(
            new ExamResource($exam->load(['examType', 'schedules.subject'])),
            'Exam retrieved successfully.',
        );
    }

    public function update(Request $request, Exam $exam): JsonResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date'],
            'calculation_rules' => ['nullable', 'array'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $exam->update($validated);

        return $this->successResponse(
            new ExamResource($exam->refresh()->load(['examType', 'schedules'])),
            'Exam updated successfully.',
        );
    }

    public function destroy(Exam $exam): JsonResponse
    {
        Gate::authorize('delete', $exam);

        $exam->delete();

        return $this->successResponse(null, 'Exam deleted successfully.');
    }
}
