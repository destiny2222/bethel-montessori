<?php

namespace App\Http\Resources;

use App\Models\LessonPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LessonPlan
 */
class LessonPlanResource extends JsonResource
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
            'lesson_id' => $this->lesson_id,
            'topic_id' => $this->topic_id,
            'lesson_date' => $this->lesson_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'objectives' => $this->objectives,
            'teaching_method' => $this->teaching_method,
            'note' => $this->note,
            'status' => $this->status,
            'lesson' => $this->whenLoaded('lesson', fn () => $this->lesson ? (new LessonResource($this->lesson))->resolve($request) : null),
            'topic' => $this->whenLoaded('topic', fn () => $this->topic ? (new TopicResource($this->topic))->resolve($request) : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
