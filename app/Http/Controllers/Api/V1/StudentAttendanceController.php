<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Attendance\MarkStudentAttendanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\MarkStudentAttendanceRequest;
use App\Http\Requests\Attendance\UpdateStudentAttendanceRequest;
use App\Http\Resources\StudentAttendanceResource;
use App\Models\Admin;
use App\Models\StudentAttendance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StudentAttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', StudentAttendance::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = StudentAttendance::query()->with(['student', 'subject'])->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($user instanceof User && $user->hasRole('parent') && ! $user->hasAnyRole(['super_admin', 'school_admin', 'teacher', 'accountant'])) {
            $query->whereHas('student.guardians', fn ($q) => $q->where('guardians.user_id', $user->id));
        } elseif ($user instanceof User && $user->hasRole('student') && ! $user->hasAnyRole(['super_admin', 'school_admin', 'teacher', 'accountant'])) {
            $query->whereHas('student', fn ($q) => $q->where('students.user_id', $user->id));
        }

        if ($request->filled('academic_session_id')) {
            $query->where('academic_session_id', $request->string('academic_session_id')->toString());
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', $request->string('class_model_id')->toString());
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->string('section_id')->toString());
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->string('subject_id')->toString());
        } elseif ($request->boolean('daily_only')) {
            $query->whereNull('subject_id');
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id')->toString());
        }

        if ($request->filled('attendance_date')) {
            $query->whereDate('attendance_date', $request->string('attendance_date')->toString());
        }

        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $attendances = $query->orderByDesc('attendance_date')->paginate($perPage);

        return $this->successResponse(
            StudentAttendanceResource::collection($attendances),
            'Student attendance records retrieved successfully.',
        );
    }

    public function store(
        MarkStudentAttendanceRequest $request,
        MarkStudentAttendanceAction $action,
    ): JsonResponse {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        $records = $action->handle(
            (string) $branchId,
            $request->string('academic_session_id')->toString(),
            $request->string('class_model_id')->toString(),
            $request->input('section_id'),
            $request->input('subject_id'),
            $request->string('attendance_date')->toString(),
            $request->validated('records'),
            $request->user()?->id,
        );

        return $this->successResponse(
            StudentAttendanceResource::collection($records),
            'Student attendance marked successfully.',
            201,
        );
    }

    public function show(StudentAttendance $student_attendance): JsonResponse
    {
        Gate::authorize('view', $student_attendance);

        return $this->successResponse(
            new StudentAttendanceResource($student_attendance->load(['student', 'subject'])),
            'Student attendance record retrieved successfully.',
        );
    }

    public function update(
        UpdateStudentAttendanceRequest $request,
        StudentAttendance $student_attendance,
    ): JsonResponse {
        $student_attendance->update([
            ...$request->validated(),
            'marked_by' => $request->user()?->id,
        ]);

        return $this->successResponse(
            new StudentAttendanceResource($student_attendance->refresh()->load(['student', 'subject'])),
            'Student attendance record updated successfully.',
        );
    }

    public function destroy(StudentAttendance $student_attendance): JsonResponse
    {
        Gate::authorize('delete', $student_attendance);

        $student_attendance->delete();

        return $this->successResponse(null, 'Student attendance record deleted successfully.');
    }
}
