<?php

namespace App\Http\Resources;

use App\Models\FeeGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FeeGroup
 */
class FeeGroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'fee_types' => FeeTypeResource::collection($this->whenLoaded('feeTypes')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
