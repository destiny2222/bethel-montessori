<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Exam\SubmitOnlineExamAttemptAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\StoreOnlineExamRequest;
use App\Http\Requests\Exam\SubmitOnlineExamAttemptRequest;
use App\Http\Resources\OnlineExamAttemptResource;
use App\Http\Resources\OnlineExamResource;
use App\Models\Admin;
use App\Models\OnlineExam;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class OnlineExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', OnlineExam::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = OnlineExam::query()->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $onlineExams = $query->latest()->paginate($perPage);

        return $this->successResponse(
            OnlineExamResource::collection($onlineExams),
            'Online exams retrieved successfully.',
        );
    }

    public function store(StoreOnlineExamRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $questionIds = Arr::pull($validated, 'question_ids', []);

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;
        $validated['created_by'] = $request->user()?->id;

        $onlineExam = OnlineExam::query()->create($validated);

        if ($questionIds !== []) {
            $onlineExam->questions()->sync($questionIds);
        }

        return $this->successResponse(
            new OnlineExamResource($onlineExam->load('questions.options')),
            'Online exam created successfully.',
            201,
        );
    }

    public function show(OnlineExam $online_exam): JsonResponse
    {
        Gate::authorize('view', $online_exam);

        return $this->successResponse(
            new OnlineExamResource($online_exam->load('questions.options')),
            'Online exam retrieved successfully.',
        );
    }

    public function submitAttempt(
        SubmitOnlineExamAttemptRequest $request,
        OnlineExam $online_exam,
        SubmitOnlineExamAttemptAction $action,
    ): JsonResponse {
        $attempt = $action->submit(
            $online_exam,
            $request->string('student_id')->toString(),
            $request->validated('answers'),
        );

        return $this->successResponse(
            new OnlineExamAttemptResource($attempt),
            'Online exam submitted and graded successfully.',
            201,
        );
    }

    public function destroy(OnlineExam $online_exam): JsonResponse
    {
        Gate::authorize('delete', $online_exam);

        $online_exam->delete();

        return $this->successResponse(null, 'Online exam deleted successfully.');
    }
}
