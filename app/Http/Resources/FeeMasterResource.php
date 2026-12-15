<?php

namespace App\Http\Resources;

use App\Models\FeeMaster;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FeeMaster
 */
class FeeMasterResource extends JsonResource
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
            'class_model_id' => $this->class_model_id,
            'fee_group_id' => $this->fee_group_id,
            'fee_type_id' => $this->fee_type_id,
            'amount' => $this->amount,
            'due_date' => $this->due_date?->toDateString(),
            'fine_amount' => $this->fine_amount,
            'is_active' => $this->is_active,
            'fee_group' => new FeeGroupResource($this->whenLoaded('feeGroup')),
            'fee_type' => new FeeTypeResource($this->whenLoaded('feeType')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
