<?php

namespace App\Http\Requests\Academic;

use App\Models\Subject;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', Subject::class)) {
            return false;
        }

        $branchId = $this->resolveBranchId();

        return $branchId !== null && $user->canAccessBranch($branchId);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $branchId = $this->resolveBranchId();

        return [
            'branch_id' => [
                'sometimes',
                'required',
                'uuid',
                Rule::exists('branches', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'code')->where('branch_id', $branchId),
            ],
            'type' => ['sometimes', 'string', Rule::in(['theory', 'practical', 'both'])],
            'is_optional' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
        ];
    }

    protected function resolveBranchId(): ?string
    {
        return $this->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $this->user()?->branch_id);
    }
}
