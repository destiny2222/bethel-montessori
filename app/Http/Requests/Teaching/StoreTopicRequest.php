<?php

namespace App\Http\Requests\Teaching;

use App\Models\Topic;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTopicRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', Topic::class)) {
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
            'lesson_id' => ['required', 'uuid', Rule::exists('lessons', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_completed' => ['sometimes', 'boolean'],
            'completed_at' => ['nullable', 'date'],
        ];
    }
}
