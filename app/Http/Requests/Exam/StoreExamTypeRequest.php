<?php

namespace App\Http\Requests\Exam;

use App\Models\ExamType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', ExamType::class)) {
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
            'name' => ['required', 'string', 'max:150'],
            'default_weight' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'calculation_rules' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
