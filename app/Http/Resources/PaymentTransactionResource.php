<?php

namespace App\Http\Resources;

use App\Enums\PaymentProvider;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PaymentTransaction
 */
class PaymentTransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $providerValue = $this->provider instanceof PaymentProvider
            ? $this->provider->value
            : (string) $this->provider;

        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'enrollment_application_id' => $this->enrollment_application_id,
            'invoice_id' => $this->invoice_id,
            'student_id' => $this->student_id,
            'payment_id' => $this->payment_id,
            'provider' => $providerValue,
            'reference' => $this->reference,
            'provider_reference' => $this->provider_reference,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'checkout_url' => $this->checkout_url,
            'customer_email' => $this->customer_email,
            'customer_name' => $this->customer_name,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'enrollment' => new EnrollmentApplicationResource($this->whenLoaded('enrollmentApplication')),
            'invoice' => new InvoiceResource($this->whenLoaded('invoice')),
            'payment' => new PaymentResource($this->whenLoaded('payment')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
