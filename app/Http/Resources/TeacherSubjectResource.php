<?php

namespace App\Http\Resources;

use App\Models\TeacherSubject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TeacherSubject
 */
class TeacherSubjectResource extends JsonResource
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
            'staff_id' => $this->staff_id,
            'class_model_id' => $this->class_model_id,
            'section_id' => $this->section_id,
            'subject_id' => $this->subject_id,
            'staff' => $this->whenLoaded('staff', fn () => (new StaffResource($this->staff))->resolve($request)),
            'class_model' => $this->whenLoaded('classModel', fn () => (new ClassModelResource($this->classModel))->resolve($request)),
            'section' => $this->whenLoaded('section', fn () => $this->section ? (new SectionResource($this->section))->resolve($request) : null),
            'subject' => $this->whenLoaded('subject', fn () => (new SubjectResource($this->subject))->resolve($request)),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
