<?php

namespace App\Http\Requests\Teaching;

use App\Models\Homework;
use App\Services\TeachingFileStorageService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitHomeworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Homework|null $homework */
        $homework = $this->route('homework');

        return $user !== null && $homework !== null && $user->can('submit', $homework);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'content' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:'.TeachingFileStorageService::ALLOWED_MIMES, 'max:20480'],
        ];
    }
}
