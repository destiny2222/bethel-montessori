<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'invoice_id' => $this->invoice_id,
            'student_id' => $this->student_id,
            'payment_method_id' => $this->payment_method_id,
            'bank_account_id' => $this->bank_account_id,
            'provider' => $this->provider,
            'payment_transaction_id' => $this->payment_transaction_id,
            'receipt_number' => $this->receipt_number,
            'amount' => $this->amount,
            'payment_date' => $this->payment_date?->toDateString(),
            'reference' => $this->reference,
            'note' => $this->note,
            'collected_by' => $this->collected_by,
            'invoice' => new InvoiceResource($this->whenLoaded('invoice')),
            'student' => new StudentResource($this->whenLoaded('student')),
            'payment_method' => new PaymentMethodResource($this->whenLoaded('paymentMethod')),
            'bank_account' => new BankAccountResource($this->whenLoaded('bankAccount')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
