<?php

namespace App\Http\Resources;

use App\Models\GradeScale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GradeScale
 */
class GradeScaleResource extends JsonResource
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
            'grade' => $this->grade,
            'min_score' => (float) $this->min_score,
            'max_score' => (float) $this->max_score,
            'grade_point' => $this->grade_point !== null ? (float) $this->grade_point : null,
            'remark' => $this->remark,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
