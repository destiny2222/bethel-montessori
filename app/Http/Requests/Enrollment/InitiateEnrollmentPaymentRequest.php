<?php

namespace App\Http\Requests\Enrollment;

use App\Enums\PaymentProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiateEnrollmentPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'provider' => ['nullable', 'string', Rule::enum(PaymentProvider::class)],
            'callback_url' => ['nullable', 'url', 'max:500'],
            'reactivate' => ['sometimes', 'boolean'],
        ];
    }
}
