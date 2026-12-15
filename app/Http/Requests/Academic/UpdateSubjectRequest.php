<?php

namespace App\Http\Requests\Academic;

use App\Models\Subject;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Subject|null $subject */
        $subject = $this->route('subject');

        return $user !== null && $subject !== null && $user->can('update', $subject);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Subject $subject */
        $subject = $this->route('subject');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'code')
                    ->where('branch_id', $subject->branch_id)
                    ->ignore($subject->id),
            ],
            'type' => ['sometimes', 'string', Rule::in(['theory', 'practical', 'both'])],
            'is_optional' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
        ];
    }
}
