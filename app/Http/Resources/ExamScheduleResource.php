<?php

namespace App\Http\Resources;

use App\Models\ExamSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExamSchedule
 */
class ExamScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'exam_id' => $this->exam_id,
            'class_model_id' => $this->class_model_id,
            'section_id' => $this->section_id,
            'subject_id' => $this->subject_id,
            'classroom_id' => $this->classroom_id,
            'exam_date' => $this->exam_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'max_ca_marks' => (float) $this->max_ca_marks,
            'max_exam_marks' => (float) $this->max_exam_marks,
            'pass_marks' => (float) $this->pass_marks,
            'subject' => $this->whenLoaded('subject', fn () => (new SubjectResource($this->subject))->resolve($request)),
        ];
    }
}
