<?php

namespace App\Http\Requests\Exam;

use App\Models\OnlineExam;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitOnlineExamAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var OnlineExam|null $onlineExam */
        $onlineExam = $this->route('online_exam');

        return $user !== null && $onlineExam !== null && $user->can('take', $onlineExam);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'uuid', Rule::exists('questions', 'id')->whereNull('deleted_at')],
            'answers.*.selected_option_id' => ['nullable', 'uuid'],
            'answers.*.answer_text' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
