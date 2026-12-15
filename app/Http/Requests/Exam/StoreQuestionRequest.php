<?php

namespace App\Http\Requests\Exam;

use App\Enums\QuestionType;
use App\Models\Question;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', Question::class)) {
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
            'class_model_id' => ['required', 'uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['required', 'uuid', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'type' => ['required', Rule::enum(QuestionType::class)],
            'question_text' => ['required', 'string', 'max:5000'],
            'marks' => ['sometimes', 'numeric', 'min:0.5', 'max:100'],
            'correct_answer' => [
                Rule::requiredIf(fn () => in_array($this->input('type'), ['true_false', 'fill_blank'], true)),
                'nullable',
                'string',
                'max:500',
            ],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'options' => [
                Rule::requiredIf(fn () => $this->input('type') === 'mcq'),
                'nullable',
                'array',
                'min:2',
            ],
            'options.*.option_text' => ['required_with:options', 'string', 'max:1000'],
            'options.*.is_correct' => ['required_with:options', 'boolean'],
        ];
    }
}
