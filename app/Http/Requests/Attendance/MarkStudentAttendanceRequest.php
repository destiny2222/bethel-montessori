<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\StudentAttendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkStudentAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', StudentAttendance::class)) {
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
            'academic_session_id' => ['required', 'uuid', Rule::exists('academic_sessions', 'id')->whereNull('deleted_at')],
            'class_model_id' => ['required', 'uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'section_id' => ['nullable', 'uuid', Rule::exists('sections', 'id')->whereNull('deleted_at')],
            'subject_id' => ['nullable', 'uuid', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'uuid', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'records.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'records.*.remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
