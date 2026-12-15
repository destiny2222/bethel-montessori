<?php

namespace App\Http\Resources;

use App\Models\StudentClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StudentClass
 */
class StudentClassResource extends JsonResource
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
            'class_model_id' => $this->class_model_id,
            'section_id' => $this->section_id,
            'roll_number' => $this->roll_number,
            'status' => $this->status,
            'is_current' => (bool) $this->is_current,
            'enrolled_at' => $this->enrolled_at?->toISOString(),
            'academic_session' => $this->whenLoaded('academicSession', fn () => (new AcademicSessionResource($this->academicSession))->resolve($request)),
            'class_model' => $this->whenLoaded('classModel', fn () => (new ClassModelResource($this->classModel))->resolve($request)),
            'section' => $this->whenLoaded('section', fn () => $this->section ? (new SectionResource($this->section))->resolve($request) : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
