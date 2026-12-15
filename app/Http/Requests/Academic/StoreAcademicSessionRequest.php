<?php

namespace App\Http\Requests\Academic;

use App\Models\AcademicSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', AcademicSession::class)) {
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
            'name' => ['required', 'string', 'max:100'],
            'term' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
