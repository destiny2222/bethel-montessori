<?php

namespace App\Http\Resources;

use App\Models\ExamAttendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExamAttendance
 */
class ExamAttendanceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'exam_schedule_id' => $this->exam_schedule_id,
            'student_id' => $this->student_id,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'marked_by' => $this->marked_by,
            'student' => $this->whenLoaded('student', fn () => (new StudentResource($this->student))->resolve($request)),
            'exam_schedule' => $this->whenLoaded('examSchedule', fn () => (new ExamScheduleResource($this->examSchedule))->resolve($request)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
