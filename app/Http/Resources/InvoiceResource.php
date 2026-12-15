<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'academic_session_id' => $this->academic_session_id,
            'student_id' => $this->student_id,
            'fee_master_id' => $this->fee_master_id,
            'fee_discount_id' => $this->fee_discount_id,
            'invoice_number' => $this->invoice_number,
            'title' => $this->title,
            'subtotal_amount' => $this->subtotal_amount,
            'discount_amount' => $this->discount_amount,
            'fine_amount' => $this->fine_amount,
            'total_amount' => $this->total_amount,
            'paid_amount' => $this->paid_amount,
            'balance_amount' => $this->balance_amount,
            'due_date' => $this->due_date?->toDateString(),
            'status' => $this->status,
            'created_by' => $this->created_by,
            'student' => new StudentResource($this->whenLoaded('student')),
            'fee_master' => new FeeMasterResource($this->whenLoaded('feeMaster')),
            'fee_discount' => new FeeDiscountResource($this->whenLoaded('feeDiscount')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
