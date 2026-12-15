<?php

namespace App\Http\Resources;

use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StudentAttendance
 */
class StudentAttendanceResource extends JsonResource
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
            'student_id' => $this->student_id,
            'attendance_date' => $this->attendance_date?->toDateString(),
            'status' => $this->status?->value ?? $this->status,
            'remarks' => $this->remarks,
            'marked_by' => $this->marked_by,
            'student' => $this->whenLoaded('student', fn () => (new StudentResource($this->student))->resolve($request)),
            'subject' => $this->whenLoaded('subject', fn () => $this->subject ? (new SubjectResource($this->subject))->resolve($request) : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
