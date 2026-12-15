<?php

namespace App\Http\Requests\Enrollment;

use App\Models\EnrollmentApplication;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewEnrollmentApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var EnrollmentApplication|null $enrollment */
        $enrollment = $this->route('enrollment');

        if (! $user || ! $enrollment) {
            return false;
        }

        return $user->can('review', $enrollment);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['accept', 'reject'])],
            'admission_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('students', 'admission_number'),
            ],
            'rejection_reason' => [
                Rule::requiredIf(fn () => $this->input('action') === 'reject'),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }
}
