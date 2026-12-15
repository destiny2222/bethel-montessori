<?php

namespace App\Http\Resources;

use App\Models\Mark;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Mark
 */
class MarkResource extends JsonResource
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
            'exam_id' => $this->exam_id,
            'class_model_id' => $this->class_model_id,
            'section_id' => $this->section_id,
            'subject_id' => $this->subject_id,
            'student_id' => $this->student_id,
            'ca_score' => (float) $this->ca_score,
            'exam_score' => (float) $this->exam_score,
            'total_score' => (float) $this->total_score,
            'grade' => $this->grade,
            'remark' => $this->remark,
            'is_absent' => (bool) $this->is_absent,
            'entered_by' => $this->entered_by,
            'student' => $this->whenLoaded('student', fn () => (new StudentResource($this->student))->resolve($request)),
            'subject' => $this->whenLoaded('subject', fn () => (new SubjectResource($this->subject))->resolve($request)),
        ];
    }
}
