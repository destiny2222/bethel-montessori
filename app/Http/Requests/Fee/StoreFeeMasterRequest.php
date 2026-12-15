<?php

namespace App\Http\Requests\Fee;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeeMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['sometimes', 'uuid', 'exists:branches,id'],
            'academic_session_id' => ['required', 'uuid', 'exists:academic_sessions,id'],
            'class_model_id' => ['nullable', 'uuid', 'exists:classes,id'],
            'fee_group_id' => ['required', 'uuid', 'exists:fee_groups,id'],
            'fee_type_id' => ['required', 'uuid', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'fine_amount' => ['sometimes', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
