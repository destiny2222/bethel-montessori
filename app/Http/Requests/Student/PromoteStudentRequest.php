<?php

namespace App\Http\Requests\Student;

use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromoteStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Student|null $student */
        $student = $this->route('student');

        return $user !== null && $student !== null && $user->can('promote', $student);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_academic_session_id' => ['required', 'uuid', Rule::exists('academic_sessions', 'id')->whereNull('deleted_at')],
            'target_class_model_id' => ['required', 'uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'target_section_id' => ['nullable', 'uuid', Rule::exists('sections', 'id')->whereNull('deleted_at')],
            'roll_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}
