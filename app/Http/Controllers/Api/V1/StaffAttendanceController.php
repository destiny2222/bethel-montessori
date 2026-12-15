<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Attendance\MarkStaffAttendanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\MarkStaffAttendanceRequest;
use App\Http\Requests\Attendance\UpdateStaffAttendanceRequest;
use App\Http\Resources\StaffAttendanceResource;
use App\Models\Admin;
use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StaffAttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', StaffAttendance::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = StaffAttendance::query()->with('staff')->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleIds = $accessibleIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleIds);
        }

        if ($request->filled('staff_id')) {
            $query->where('staff_id', $request->string('staff_id')->toString());
        }

        if ($request->filled('attendance_date')) {
            $query->whereDate('attendance_date', $request->string('attendance_date')->toString());
        }

        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $attendances = $query->orderByDesc('attendance_date')->paginate($perPage);

        return $this->successResponse(
            StaffAttendanceResource::collection($attendances),
            'Staff attendance records retrieved successfully.',
        );
    }

    public function store(
        MarkStaffAttendanceRequest $request,
        MarkStaffAttendanceAction $action,
    ): JsonResponse {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        $records = $action->handle(
            (string) $branchId,
            $request->string('attendance_date')->toString(),
            $request->validated('records'),
            $request->user()?->id,
        );

        return $this->successResponse(
            StaffAttendanceResource::collection($records),
            'Staff attendance marked successfully.',
            201,
        );
    }

    public function show(StaffAttendance $staff_attendance): JsonResponse
    {
        Gate::authorize('view', $staff_attendance);

        return $this->successResponse(
            new StaffAttendanceResource($staff_attendance->load('staff')),
            'Staff attendance record retrieved successfully.',
        );
    }

    public function update(
        UpdateStaffAttendanceRequest $request,
        StaffAttendance $staff_attendance,
    ): JsonResponse {
        $staff_attendance->update([
            ...$request->validated(),
            'marked_by' => $request->user()?->id,
        ]);

        return $this->successResponse(
            new StaffAttendanceResource($staff_attendance->refresh()->load('staff')),
            'Staff attendance record updated successfully.',
        );
    }

    public function destroy(StaffAttendance $staff_attendance): JsonResponse
    {
        Gate::authorize('delete', $staff_attendance);

        $staff_attendance->delete();

        return $this->successResponse(null, 'Staff attendance record deleted successfully.');
    }
}
