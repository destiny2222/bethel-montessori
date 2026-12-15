<?php

namespace App\Http\Resources;

use App\Models\OnlineExam;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OnlineExam
 */
class OnlineExamResource extends JsonResource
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
            'title' => $this->title,
            'instructions' => $this->instructions,
            'starts_at' => $this->starts_at?->toISOString(),
            'ends_at' => $this->ends_at?->toISOString(),
            'duration_minutes' => $this->duration_minutes,
            'pass_percentage' => (float) $this->pass_percentage,
            'is_published' => (bool) $this->is_published,
            'questions' => $this->whenLoaded('questions', fn () => QuestionResource::collection($this->questions)->resolve($request)),
        ];
    }
}
