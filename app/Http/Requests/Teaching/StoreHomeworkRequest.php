<?php

namespace App\Http\Requests\Teaching;

use App\Models\Homework;
use App\Services\TeachingFileStorageService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHomeworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', Homework::class)) {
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
            'homework_date' => ['required', 'date'],
            'submission_date' => ['required', 'date', 'after_or_equal:homework_date'],
            'max_marks' => ['sometimes', 'numeric', 'min:1', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:'.TeachingFileStorageService::ALLOWED_MIMES, 'max:20480'],
        ];
    }
}
