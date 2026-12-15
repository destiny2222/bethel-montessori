<?php

namespace App\Http\Requests\Teaching;

use App\Models\LessonPlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', LessonPlan::class)) {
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
            'subject_id' => ['required', 'uuid', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'staff_id' => ['nullable', 'uuid', Rule::exists('staff', 'id')->whereNull('deleted_at')],
            'lesson_id' => ['nullable', 'uuid', Rule::exists('lessons', 'id')->whereNull('deleted_at')],
            'topic_id' => ['nullable', 'uuid', Rule::exists('topics', 'id')->whereNull('deleted_at')],
            'lesson_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'objectives' => ['nullable', 'string', 'max:3000'],
            'teaching_method' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:3000'],
            'status' => ['sometimes', 'string', Rule::in(['planned', 'in_progress', 'completed', 'cancelled'])],
        ];
    }
}
