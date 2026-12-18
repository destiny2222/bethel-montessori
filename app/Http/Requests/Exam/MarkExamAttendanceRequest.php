<?php

namespace App\Http\Requests\Exam;

use App\Enums\AttendanceStatus;
use App\Models\ExamAttendance;
use App\Models\ExamSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkExamAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user may mark attendance for the given exam schedule's branch.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', ExamAttendance::class)) {
            return false;
        }

        $schedule = $this->examSchedule();

        return $schedule === null || $user->canAccessBranch($schedule->branch_id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exam_schedule_id' => ['required', 'uuid', Rule::exists('exam_schedules', 'id')],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('students', 'id')
                    ->where('branch_id', $this->examSchedule()?->branch_id)
                    ->whereNull('deleted_at'),
            ],
            'records.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'records.*.student_id.exists' => 'Each student must belong to the same branch as the exam schedule.',
        ];
    }

    /**
     * The exam schedule referenced by the request, if it exists.
     */
    public function examSchedule(): ?ExamSchedule
    {
        $scheduleId = $this->input('exam_schedule_id');

        if (! is_string($scheduleId)) {
            return null;
        }

        return once(fn (): ?ExamSchedule => ExamSchedule::query()->find($scheduleId));
    }
}
