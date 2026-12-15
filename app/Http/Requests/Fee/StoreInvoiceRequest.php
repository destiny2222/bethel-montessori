<?php

namespace App\Http\Requests\Fee;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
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
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'fee_master_id' => ['nullable', 'uuid', 'exists:fee_masters,id'],
            'fee_discount_id' => ['nullable', 'uuid', 'exists:fee_discounts,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'subtotal_amount' => ['required_without:fee_master_id', 'nullable', 'numeric', 'min:0'],
            'fine_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ];
    }
}
