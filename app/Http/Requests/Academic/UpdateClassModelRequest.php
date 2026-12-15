<?php

namespace App\Http\Requests\Academic;

use App\Enums\Program;
use App\Models\ClassModel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var ClassModel|null $classModel */
        $classModel = $this->route('school_class');

        return $user !== null && $classModel !== null && $user->can('update', $classModel);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'program' => ['sometimes', 'required', Rule::enum(Program::class)],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:50'],
            'level' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['uuid', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
        ];
    }
}
