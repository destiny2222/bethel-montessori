<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StoreExamScheduleRequest;
use App\Http\Resources\ExamScheduleResource;
use App\Models\Admin;
use App\Models\ExamSchedule;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ExamSchedule::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = ExamSchedule::query()->with('subject')->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->string('exam_id')->toString());
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        $schedules = $query->orderBy('exam_date')->orderBy('start_time')->get();

        return $this->successResponse(
            ExamScheduleResource::collection($schedules),
            'Exam schedules retrieved successfully.',
        );
    }

    public function store(StoreExamScheduleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $schedule = ExamSchedule::query()->create($validated);

        return $this->successResponse(
            new ExamScheduleResource($schedule->load('subject')),
            'Exam schedule created successfully.',
            201,
        );
    }

    public function destroy(ExamSchedule $exam_schedule): JsonResponse
    {
        Gate::authorize('delete', $exam_schedule);

        $exam_schedule->delete();

        return $this->successResponse(null, 'Exam schedule deleted successfully.');
    }
}
