<?php

namespace App\Http\Resources;

use App\Models\FeeType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FeeType
 */
class FeeTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'fee_group_id' => $this->fee_group_id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'fee_group' => new FeeGroupResource($this->whenLoaded('feeGroup')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
