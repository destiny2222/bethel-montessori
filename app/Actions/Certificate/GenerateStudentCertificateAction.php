<?php

namespace App\Actions\Certificate;

use App\Models\Branch;
use App\Models\CertificateTemplate;
use App\Models\IssuedCertificate;
use App\Models\Student;
use App\Services\AuditLogService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

class GenerateStudentCertificateAction
{
    /**
     * @param  array{
     *     branch_id: string,
     *     student_id: string,
     *     certificate_template_id?: string|null,
     *     type?: string|null,
     *     issue_date?: string|null,
     *     custom_html?: string|null
     * }  $data
     */
    public function execute(array $data, Authenticatable $issuer): IssuedCertificate
    {
        return DB::transaction(function () use ($data, $issuer): IssuedCertificate {
            $branch = Branch::query()->findOrFail($data['branch_id']);
            $student = Student::query()->findOrFail($data['student_id']);

            $template = ! empty($data['certificate_template_id'])
                ? CertificateTemplate::query()->findOrFail($data['certificate_template_id'])
                : null;

            $issueDate = $data['issue_date'] ?? now()->toDateString();
            $certificateNumber = $this->generateCertificateNumber($branch);

            $rawHtml = $data['custom_html']
                ?? $template?->body_html
                ?? '<div class="certificate"><h1>Certificate of Achievement</h1><p>This certifies that <strong>{student_name}</strong> ({admission_number}) of <strong>{branch_name}</strong> ({program}) was awarded this certificate on {issue_date}.</p><small>Ref: {certificate_number}</small></div>';

            $placeholders = [
                '{student_name}' => trim($student->first_name.' '.($student->middle_name ? $student->middle_name.' ' : '').$student->surname),
                '{admission_number}' => (string) $student->admission_number,
                '{program}' => is_object($student->program) ? $student->program->value : (string) $student->program,
                '{branch_name}' => $branch->name,
                '{issue_date}' => $issueDate,
                '{certificate_number}' => $certificateNumber,
            ];

            $renderedHtml = strtr($rawHtml, array_map(fn (string $value): string => e($value), $placeholders));

            $certificate = IssuedCertificate::query()->create([
                'branch_id' => $branch->id,
                'certificate_template_id' => $template?->id,
                'student_id' => $student->id,
                'certificate_number' => $certificateNumber,
                'type' => $data['type'] ?? ($template?->type ?? 'certificate'),
                'rendered_html' => $renderedHtml,
                'issue_date' => $issueDate,
                'issued_by' => (string) $issuer->getAuthIdentifier(),
            ]);

            AuditLogService::record(
                action: 'certificate.generated',
                auditable: $certificate,
                actor: $issuer,
                newValues: [
                    'certificate_number' => $certificate->certificate_number,
                    'student_id' => $student->id,
                    'type' => $certificate->type,
                ],
                branchId: $branch->id,
            );

            return $certificate->load(['student', 'template']);
        });
    }

    protected function generateCertificateNumber(Branch $branch): string
    {
        $year = now()->format('Y');
        $prefix = strtoupper($branch->code).'/CERT/'.$year.'/';

        $count = IssuedCertificate::withoutGlobalScopes()
            ->withTrashed()
            ->where('branch_id', $branch->id)
            ->where('certificate_number', 'like', $prefix.'%')
            ->count();

        return $prefix.str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);
    }
}
