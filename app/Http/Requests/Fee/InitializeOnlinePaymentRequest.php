<?php

namespace App\Http\Requests\Fee;

use App\Enums\PaymentProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitializeOnlinePaymentRequest extends FormRequest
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
            'invoice_id' => ['required', 'uuid', 'exists:invoices,id'],
            'provider' => ['nullable', 'string', Rule::enum(PaymentProvider::class)],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'callback_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
