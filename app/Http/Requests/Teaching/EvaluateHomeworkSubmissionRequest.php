<?php

namespace App\Http\Requests\Teaching;

use App\Models\Homework;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EvaluateHomeworkSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Homework|null $homework */
        $homework = $this->route('homework');

        return $user !== null && $homework !== null && $user->can('evaluate', $homework);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Homework|null $homework */
        $homework = $this->route('homework');

        return [
            'marks_obtained' => array_filter([
                'required',
                'numeric',
                'min:0',
                $homework?->max_marks !== null ? 'max:'.((float) $homework->max_marks) : null,
            ]),
            'evaluation_remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
