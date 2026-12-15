<?php

namespace App\Http\Resources;

use App\Models\ClassRoutine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassRoutine
 */
class ClassRoutineResource extends JsonResource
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
            'section_id' => $this->section_id,
            'subject_id' => $this->subject_id,
            'staff_id' => $this->staff_id,
            'classroom_id' => $this->classroom_id,
            'day_of_week' => $this->day_of_week,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'class_model' => $this->whenLoaded('classModel', fn () => (new ClassModelResource($this->classModel))->resolve($request)),
            'section' => $this->whenLoaded('section', fn () => $this->section ? (new SectionResource($this->section))->resolve($request) : null),
            'subject' => $this->whenLoaded('subject', fn () => (new SubjectResource($this->subject))->resolve($request)),
            'staff' => $this->whenLoaded('staff', fn () => $this->staff ? (new StaffResource($this->staff))->resolve($request) : null),
            'classroom' => $this->whenLoaded('classroom', fn () => $this->classroom ? (new ClassroomResource($this->classroom))->resolve($request) : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
