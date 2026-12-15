<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\EvaluateHomeworkSubmissionRequest;
use App\Http\Requests\Teaching\StoreHomeworkRequest;
use App\Http\Requests\Teaching\SubmitHomeworkRequest;
use App\Http\Resources\HomeworkResource;
use App\Http\Resources\HomeworkSubmissionResource;
use App\Models\Admin;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\User;
use App\Services\TeachingFileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class HomeworkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Homework::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Homework::query()->forBranch();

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

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->string('subject_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $homeworks = $query->latest()->paginate($perPage);

        return $this->successResponse(
            HomeworkResource::collection($homeworks),
            'Homeworks retrieved successfully.',
        );
    }

    public function store(
        StoreHomeworkRequest $request,
        TeachingFileStorageService $fileStorage,
    ): JsonResponse {
        $validated = $request->validated();
        Arr::pull($validated, 'file');

        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        if ($request->hasFile('file')) {
            $validated = array_merge(
                $validated,
                $fileStorage->store($request->file('file'), 'homeworks'),
            );
        }

        $homework = Homework::query()->create($validated);

        return $this->successResponse(
            new HomeworkResource($homework),
            'Homework created successfully.',
            201,
        );
    }

    public function show(Homework $homework): JsonResponse
    {
        Gate::authorize('view', $homework);

        return $this->successResponse(
            new HomeworkResource($homework->load('submissions.student')),
            'Homework retrieved successfully.',
        );
    }

    public function submit(
        SubmitHomeworkRequest $request,
        Homework $homework,
        TeachingFileStorageService $fileStorage,
    ): JsonResponse {
        $payload = [
            'branch_id' => $homework->branch_id,
            'content' => $request->input('content'),
            'submitted_at' => now(),
            'status' => 'submitted',
        ];

        if ($request->hasFile('file')) {
            $payload = array_merge(
                $payload,
                $fileStorage->store($request->file('file'), 'homework-submissions'),
            );
        }

        $submission = HomeworkSubmission::query()->updateOrCreate(
            [
                'homework_id' => $homework->id,
                'student_id' => $request->string('student_id')->toString(),
            ],
            $payload,
        );

        return $this->successResponse(
            new HomeworkSubmissionResource($submission->load('student')),
            'Homework submitted successfully.',
            201,
        );
    }

    public function evaluate(
        EvaluateHomeworkSubmissionRequest $request,
        Homework $homework,
        HomeworkSubmission $submission,
    ): JsonResponse {
        if ($submission->homework_id !== $homework->id) {
            return $this->errorResponse('Submission does not belong to the specified homework.', 422);
        }

        $submission->update([
            'marks_obtained' => $request->validated('marks_obtained'),
            'evaluation_remarks' => $request->validated('evaluation_remarks'),
            'evaluated_by' => $request->user()?->id,
            'evaluated_at' => now(),
            'status' => 'evaluated',
        ]);

        return $this->successResponse(
            new HomeworkSubmissionResource($submission->refresh()->load('student')),
            'Homework submission evaluated successfully.',
        );
    }

    public function destroy(Homework $homework, TeachingFileStorageService $fileStorage): JsonResponse
    {
        Gate::authorize('delete', $homework);

        $fileStorage->delete($homework->file_path);
        $homework->delete();

        return $this->successResponse(null, 'Homework deleted successfully.');
    }
}
