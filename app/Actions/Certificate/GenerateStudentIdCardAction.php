<?php

namespace App\Actions\Certificate;

use App\Models\Branch;
use App\Models\Student;
use App\Models\StudentIdCard;
use App\Services\AuditLogService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

class GenerateStudentIdCardAction
{
    /**
     * @param  array{
     *     branch_id: string,
     *     student_id: string,
     *     academic_session_id?: string|null,
     *     issue_date?: string|null,
     *     expiry_date?: string|null
     * }  $data
     */
    public function execute(array $data, Authenticatable $issuer): StudentIdCard
    {
        return DB::transaction(function () use ($data, $issuer): StudentIdCard {
            $branch = Branch::query()->findOrFail($data['branch_id']);
            $student = Student::withoutGlobalScopes()->findOrFail($data['student_id']);

            $issueDate = $data['issue_date'] ?? now()->toDateString();
            $expiryDate = $data['expiry_date'] ?? now()->addYear()->toDateString();
            $cardNumber = $this->generateCardNumber($branch);

            $studentFullName = trim($student->first_name.' '.($student->middle_name ? $student->middle_name.' ' : '').$student->surname);
            $programValue = is_object($student->program) ? $student->program->value : (string) $student->program;

            $renderedHtml = sprintf(
                '<div class="student-id-card"><h2>%s</h2><p><strong>Name:</strong> %s</p><p><strong>Admission No:</strong> %s</p><p><strong>Program:</strong> %s</p><p><strong>Card No:</strong> %s</p><p><strong>Valid Until:</strong> %s</p></div>',
                e($branch->name),
                e($studentFullName),
                e((string) $student->admission_number),
                e(ucfirst($programValue)),
                e($cardNumber),
                e($expiryDate),
            );

            $idCard = StudentIdCard::query()->create([
                'branch_id' => $branch->id,
                'student_id' => $student->id,
                'academic_session_id' => $data['academic_session_id'] ?? null,
                'card_number' => $cardNumber,
                'issue_date' => $issueDate,
                'expiry_date' => $expiryDate,
                'rendered_html' => $renderedHtml,
                'status' => 'active',
                'issued_by' => (string) $issuer->getAuthIdentifier(),
            ]);

            AuditLogService::record(
                action: 'id_card.generated',
                auditable: $idCard,
                actor: $issuer,
                newValues: [
                    'card_number' => $idCard->card_number,
                    'student_id' => $student->id,
                ],
                branchId: $branch->id,
            );

            return $idCard->load(['student', 'academicSession']);
        });
    }

    protected function generateCardNumber(Branch $branch): string
    {
        $year = now()->format('Y');
        $prefix = strtoupper($branch->code).'/ID/'.$year.'/';

        $count = StudentIdCard::withoutGlobalScopes()
            ->withTrashed()
            ->where('branch_id', $branch->id)
            ->where('card_number', 'like', $prefix.'%')
            ->count();

        return $prefix.str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);
    }
}
