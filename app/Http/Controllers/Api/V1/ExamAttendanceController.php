<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Exam\MarkExamAttendanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\MarkExamAttendanceRequest;
use App\Http\Resources\ExamAttendanceResource;
use App\Models\ExamAttendance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamAttendanceController extends Controller
{
    /**
     * List exam attendance records visible to the user, optionally filtered by schedule or student.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ExamAttendance::class);

        $user = $request->user();

        $query = ExamAttendance::query()
            ->with(['student', 'examSchedule.subject'])
            ->accessibleBy($user);

        if ($user instanceof User && ! $user->hasAnyRole(['super_admin', 'school_admin', 'teacher'])) {
            if ($user->hasRole('student')) {
                $query->whereHas('student', fn ($students) => $students->where('user_id', $user->id));
            } elseif ($user->hasRole('parent')) {
                $query->whereHas('student.guardians', fn ($guardians) => $guardians->where('guardians.user_id', $user->id));
            }
        }

        if ($request->filled('exam_schedule_id')) {
            $query->where('exam_schedule_id', $request->string('exam_schedule_id')->toString());
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $perPage = min(max($request->integer('per_page', 50), 1), 200);

        return $this->successResponse(
            ExamAttendanceResource::collection($query->latest()->paginate($perPage)),
            'Exam attendance retrieved successfully.',
        );
    }

    /**
     * Mark attendance for a batch of students on an exam schedule.
     */
    public function store(MarkExamAttendanceRequest $request, MarkExamAttendanceAction $action): JsonResponse
    {
        $records = $action->handle(
            $request->examSchedule(),
            $request->validated('records'),
            (string) $request->user()->getAuthIdentifier(),
        );

        return $this->successResponse(
            ExamAttendanceResource::collection($records),
            'Exam attendance marked successfully.',
            201,
        );
    }

    /**
     * Delete a single exam attendance record.
     */
    public function destroy(ExamAttendance $examAttendance): JsonResponse
    {
        Gate::authorize('delete', $examAttendance);

        $examAttendance->delete();

        return $this->successResponse(null, 'Exam attendance record deleted successfully.');
    }
}
