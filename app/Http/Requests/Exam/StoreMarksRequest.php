<?php

namespace App\Http\Requests\Exam;

use App\Models\Exam;
use App\Models\Mark;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMarksRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', Mark::class)) {
            return false;
        }

        $examId = $this->input('exam_id');
        if (! $examId) {
            return false;
        }

        $exam = Exam::query()->find($examId);

        return $exam !== null && $user->canAccessBranch($exam->branch_id);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exam_id' => ['required', 'uuid', Rule::exists('exams', 'id')->whereNull('deleted_at')],
            'class_model_id' => ['required', 'uuid', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'section_id' => ['nullable', 'uuid', Rule::exists('sections', 'id')->whereNull('deleted_at')],
            'subject_id' => ['required', 'uuid', Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'uuid', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'records.*.ca_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'records.*.exam_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'records.*.is_absent' => ['sometimes', 'boolean'],
            'records.*.remark' => ['nullable', 'string', 'max:255'],
        ];
    }
}
