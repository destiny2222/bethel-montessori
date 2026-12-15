<?php

namespace App\Http\Resources;

use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Section
 */
class SectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'class_model_id' => $this->class_model_id,
            'class_teacher_id' => $this->class_teacher_id,
            'name' => $this->name,
            'capacity' => $this->capacity,
            'is_active' => (bool) $this->is_active,
            'class_model' => $this->whenLoaded('classModel', fn () => (new ClassModelResource($this->classModel))->resolve($request)),
            'class_teacher' => $this->whenLoaded('classTeacher', fn () => $this->classTeacher ? (new StaffResource($this->classTeacher))->resolve($request) : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
