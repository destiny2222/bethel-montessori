<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\StaffAttendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var StaffAttendance|null $attendance */
        $attendance = $this->route('staff_attendance');

        return $user !== null && $attendance !== null && $user->can('update', $attendance);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::enum(AttendanceStatus::class)],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
