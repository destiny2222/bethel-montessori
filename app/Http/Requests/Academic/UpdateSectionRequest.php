<?php

namespace App\Http\Requests\Academic;

use App\Models\Section;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Section|null $section */
        $section = $this->route('section');

        return $user !== null && $section !== null && $user->can('update', $section);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'class_model_id' => ['sometimes', 'required', 'uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'class_teacher_id' => ['nullable', 'uuid', Rule::exists('staff', 'id')->whereNull('deleted_at')],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
