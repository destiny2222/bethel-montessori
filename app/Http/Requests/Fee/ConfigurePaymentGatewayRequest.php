<?php

namespace App\Http\Requests\Fee;

use App\Enums\PaymentProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfigurePaymentGatewayRequest extends FormRequest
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
            'branch_id' => ['sometimes', 'uuid', 'exists:branches,id'],
            'provider' => ['required', 'string', Rule::enum(PaymentProvider::class)],
            'is_enabled' => ['required', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'mode' => ['sometimes', 'string', Rule::in(['test', 'live'])],
            'public_key' => ['nullable', 'string', 'max:500'],
            'secret_key' => ['nullable', 'string', 'max:500'],
            'webhook_secret' => ['nullable', 'string', 'max:500'],
            'meta' => ['nullable', 'array'],
        ];
    }
}
