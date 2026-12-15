<?php

namespace App\Http\Resources;

use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Exam
 */
class ExamResource extends JsonResource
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
            'exam_type_id' => $this->exam_type_id,
            'name' => $this->name,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'calculation_rules' => $this->calculation_rules,
            'is_published' => (bool) $this->is_published,
            'exam_type' => $this->whenLoaded('examType', fn () => (new ExamTypeResource($this->examType))->resolve($request)),
            'schedules' => $this->whenLoaded('schedules', fn () => ExamScheduleResource::collection($this->schedules)->resolve($request)),
        ];
    }
}
