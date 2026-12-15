<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\StaffAttendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkStaffAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', StaffAttendance::class)) {
            return false;
        }

        $branchId = $this->input('branch_id') ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $user->branch_id);

        return $branchId !== null && $user->canAccessBranch((string) $branchId);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'branch_id' => [
                'sometimes',
                'required',
                'uuid',
                Rule::exists('branches', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.staff_id' => ['required', 'uuid', Rule::exists('staff', 'id')->whereNull('deleted_at')],
            'records.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'records.*.check_in_time' => ['nullable', 'date_format:H:i'],
            'records.*.check_out_time' => ['nullable', 'date_format:H:i'],
            'records.*.remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
