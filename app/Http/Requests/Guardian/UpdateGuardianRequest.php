<?php

namespace App\Http\Requests\Guardian;

use App\Models\Guardian;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGuardianRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Guardian|null $guardian */
        $guardian = $this->route('guardian');

        if (! $user || ! $guardian) {
            return false;
        }

        return $user->can('update', $guardian);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['uuid', Rule::exists('students', 'id')->whereNull('deleted_at')],
        ];
    }
}
