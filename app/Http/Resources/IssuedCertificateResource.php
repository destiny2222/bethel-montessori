<?php

namespace App\Http\Resources;

use App\Models\IssuedCertificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin IssuedCertificate
 */
class IssuedCertificateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'certificate_template_id' => $this->certificate_template_id,
            'student_id' => $this->student_id,
            'certificate_number' => $this->certificate_number,
            'type' => $this->type,
            'rendered_html' => $this->rendered_html,
            'pdf_url' => route('api.v1.issued-certificates.pdf', $this->resource),
            'issue_date' => $this->issue_date?->toDateString(),
            'issued_by' => $this->issued_by,
            'student' => new StudentResource($this->whenLoaded('student')),
            'template' => new CertificateTemplateResource($this->whenLoaded('template')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
