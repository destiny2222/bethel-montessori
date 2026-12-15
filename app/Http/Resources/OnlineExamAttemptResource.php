<?php

namespace App\Http\Resources;

use App\Models\OnlineExamAttempt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OnlineExamAttempt
 */
class OnlineExamAttemptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'online_exam_id' => $this->online_exam_id,
            'student_id' => $this->student_id,
            'started_at' => $this->started_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'answers' => $this->answers ?? [],
            'total_marks' => (float) $this->total_marks,
            'obtained_marks' => (float) $this->obtained_marks,
            'percentage' => (float) $this->percentage,
            'is_passed' => (bool) $this->is_passed,
            'status' => $this->status,
        ];
    }
}
