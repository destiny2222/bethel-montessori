<?php

namespace App\Http\Resources;

use App\Models\ExamType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExamType
 */
class ExamTypeResource extends JsonResource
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
            'default_weight' => (float) $this->default_weight,
            'calculation_rules' => $this->calculation_rules,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
