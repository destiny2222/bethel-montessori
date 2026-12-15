<?php

namespace App\Http\Requests\Academic;

use App\Models\ClassRoutine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassRoutineRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var ClassRoutine|null $classRoutine */
        $classRoutine = $this->route('class_routine');

        return $user !== null && $classRoutine !== null && $user->can('update', $classRoutine);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_session_id' => ['sometimes', 'required', 'uuid', Rule::exists('academic_sessions', 'id')->whereNull('deleted_at')],
            'class_model_id' => ['sometimes', 'required', 'uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'section_id' => ['nullable', 'uuid', Rule::exists('sections', 'id')->whereNull('deleted_at')],
            'subject_id' => ['sometimes', 'required', 'uuid', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'staff_id' => ['nullable', 'uuid', Rule::exists('staff', 'id')->whereNull('deleted_at')],
            'classroom_id' => ['nullable', 'uuid', Rule::exists('classrooms', 'id')->whereNull('deleted_at')],
            'day_of_week' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']),
            ],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'end_time' => ['sometimes', 'required', 'date_format:H:i'],
        ];
    }
}
