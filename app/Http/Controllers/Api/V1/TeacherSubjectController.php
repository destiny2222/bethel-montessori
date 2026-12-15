<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreTeacherSubjectRequest;
use App\Http\Resources\TeacherSubjectResource;
use App\Models\Admin;
use App\Models\TeacherSubject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherSubjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User|Admin $user */
        $user = $request->user();

        if (! $user->isSuperAdmin() && ! $user->can('academics.view')) {
            return $this->errorResponse('This action is unauthorized.', 403);
        }

        $query = TeacherSubject::query()
            ->with(['staff', 'classModel', 'section', 'subject'])
            ->forBranch();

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

        if ($request->filled('staff_id')) {
            $query->where('staff_id', $request->string('staff_id')->toString());
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $assignments = $query->latest()->paginate($perPage);

        return $this->successResponse(
            TeacherSubjectResource::collection($assignments),
            'Teacher subject assignments retrieved successfully.',
        );
    }

    public function store(StoreTeacherSubjectRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['branch_id'] ??= app()->bound('current_branch_id')
            ? app('current_branch_id')
            : $request->user()?->branch_id;

        $assignment = TeacherSubject::query()->firstOrCreate($validated);

        return $this->successResponse(
            new TeacherSubjectResource($assignment->load(['staff', 'classModel', 'section', 'subject'])),
            'Teacher subject assigned successfully.',
            201,
        );
    }

    public function destroy(Request $request, TeacherSubject $teacher_subject): JsonResponse
    {
        /** @var User|Admin $user */
        $user = $request->user();

        if (! $user->isSuperAdmin() && (! $user->can('academics.manage') || ! $user->canAccessBranch($teacher_subject->branch_id))) {
            return $this->errorResponse('This action is unauthorized.', 403);
        }

        $teacher_subject->delete();

        return $this->successResponse(null, 'Teacher subject assignment removed successfully.');
    }
}
