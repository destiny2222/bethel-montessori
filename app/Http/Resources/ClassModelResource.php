<?php

namespace App\Http\Resources;

use App\Models\ClassModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassModel
 */
class ClassModelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'program' => $this->program?->value ?? $this->program,
            'name' => $this->name,
            'code' => $this->code,
            'level' => $this->level,
            'is_active' => (bool) $this->is_active,
            'sections' => $this->whenLoaded('sections', fn () => SectionResource::collection($this->sections)->resolve($request)),
            'subjects' => $this->whenLoaded('subjects', fn () => SubjectResource::collection($this->subjects)->resolve($request)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
