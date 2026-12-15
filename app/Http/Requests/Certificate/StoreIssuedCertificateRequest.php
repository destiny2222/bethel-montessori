<?php

namespace App\Http\Requests\Certificate;

use Illuminate\Foundation\Http\FormRequest;

class StoreIssuedCertificateRequest extends FormRequest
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
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'certificate_template_id' => ['nullable', 'uuid', 'exists:certificate_templates,id'],
            'type' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['nullable', 'date'],
            'custom_html' => ['nullable', 'string'],
        ];
    }
}
