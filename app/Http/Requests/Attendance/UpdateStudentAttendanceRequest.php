<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\StudentAttendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var StudentAttendance|null $attendance */
        $attendance = $this->route('student_attendance');

        return $user !== null && $attendance !== null && $user->can('update', $attendance);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::enum(AttendanceStatus::class)],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
