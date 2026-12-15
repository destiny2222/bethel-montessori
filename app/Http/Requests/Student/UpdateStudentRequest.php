<?php

namespace App\Http\Requests\Student;

use App\Enums\Program;
use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Student|null $student */
        $student = $this->route('student');

        if (! $user || ! $student) {
            return false;
        }

        return $user->can('update', $student);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');

        return [
            'admission_number' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('students', 'admission_number')->ignore($student->id),
            ],
            'program' => ['sometimes', 'required', Rule::enum(Program::class)],
            'surname' => ['sometimes', 'required', 'string', 'max:100'],
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['sometimes', 'required', 'string', Rule::in(['male', 'female'])],
            'profile_picture' => $this->hasFile('profile_picture')
                ? ['nullable', 'file', 'image', 'max:5120']
                : ['nullable', 'string', 'max:500'],
            'dob' => ['sometimes', 'required', 'date', 'before:today'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'address' => ['sometimes', 'required', 'string', 'max:1000'],
            'state_of_origin' => ['nullable', 'string', 'max:100'],
            'lga' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'last_class_passed' => ['nullable', 'string', 'max:100'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'genotype' => ['nullable', 'string', 'max:10'],
            'medical_conditions' => ['nullable', 'string', 'max:1000'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'graduated', 'withdrawn', 'suspended'])],
            'admitted_at' => ['nullable', 'date'],
        ];
    }
}
