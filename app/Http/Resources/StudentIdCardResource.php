<?php

namespace App\Http\Resources;

use App\Models\StudentIdCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StudentIdCard
 */
class StudentIdCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'student_id' => $this->student_id,
            'academic_session_id' => $this->academic_session_id,
            'card_number' => $this->card_number,
            'issue_date' => $this->issue_date?->toDateString(),
            'expiry_date' => $this->expiry_date?->toDateString(),
            'rendered_html' => $this->rendered_html,
            'pdf_url' => route('api.v1.student-id-cards.pdf', $this->resource),
            'status' => $this->status,
            'issued_by' => $this->issued_by,
            'student' => new StudentResource($this->whenLoaded('student')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
