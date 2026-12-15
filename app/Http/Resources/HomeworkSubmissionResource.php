<?php

namespace App\Http\Resources;

use App\Models\HomeworkSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin HomeworkSubmission
 */
class HomeworkSubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'homework_id' => $this->homework_id,
            'student_id' => $this->student_id,
            'content' => $this->content,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'marks_obtained' => $this->marks_obtained !== null ? (float) $this->marks_obtained : null,
            'evaluation_remarks' => $this->evaluation_remarks,
            'evaluated_by' => $this->evaluated_by,
            'evaluated_at' => $this->evaluated_at?->toISOString(),
            'status' => $this->status,
            'student' => $this->whenLoaded('student', fn () => (new StudentResource($this->student))->resolve($request)),
        ];
    }
}
