<?php

namespace App\Actions\Enrollment;

use App\Enums\EnrollmentStatus;
use App\Mail\EnrollmentApplicationReviewedMail;
use App\Models\Admin;
use App\Models\Branch;
use App\Models\EnrollmentApplication;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReviewEnrollmentApplicationAction
{
    /**
     * Accept a pending enrollment application, creating and linking the Student and Guardian records.
     *
     * @throws ValidationException
     */
    public function accept(
        EnrollmentApplication $enrollment,
        User|Admin $reviewer,
        ?string $customAdmissionNumber = null,
    ): EnrollmentApplication {
        if ($enrollment->status !== EnrollmentStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => ['Only pending enrollment applications can be accepted.'],
            ]);
        }

        return DB::transaction(function () use ($enrollment, $reviewer, $customAdmissionNumber): EnrollmentApplication {
            $branch = $enrollment->branch ?? Branch::query()->findOrFail($enrollment->branch_id);

            $admissionNumber = $customAdmissionNumber
                ?: $this->generateAdmissionNumber($branch);

            $student = Student::query()->create([
                'branch_id' => $branch->id,
                'admission_number' => $admissionNumber,
                'program' => $enrollment->program,
                'surname' => $enrollment->surname,
                'first_name' => $enrollment->first_name,
                'middle_name' => $enrollment->middle_name,
                'gender' => $enrollment->gender,
                'dob' => $enrollment->dob,
                'place_of_birth' => $enrollment->place_of_birth,
                'address' => $enrollment->address,
                'state_of_origin' => $enrollment->state_of_origin,
                'lga' => $enrollment->lga,
                'religion' => $enrollment->religion,
                'previous_school' => $enrollment->previous_school,
                'last_class_passed' => $enrollment->last_class_passed,
                'blood_group' => $enrollment->blood_group,
                'genotype' => $enrollment->genotype,
                'medical_conditions' => $enrollment->medical_conditions,
                'allergies' => $enrollment->allergies,
                'status' => 'active',
                'admitted_at' => now()->toDateString(),
            ]);

            $guardian = Guardian::query()->firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'email' => Str::lower($enrollment->parent_email),
                ],
                [
                    'name' => $enrollment->parent_name,
                    'phone' => $enrollment->parent_phone,
                    'occupation' => $enrollment->occupation,
                    'relationship' => $enrollment->relationship,
                    'address' => $enrollment->parent_address ?? $enrollment->address,
                    'is_active' => true,
                ],
            );

            $student->guardians()->syncWithoutDetaching([
                $guardian->id => [
                    'relationship' => $enrollment->relationship,
                    'is_primary' => true,
                ],
            ]);

            $enrollment->update([
                'status' => EnrollmentStatus::Accepted,
                'reviewed_by' => $reviewer->id,
                'reviewed_by_type' => $reviewer::class,
                'reviewed_at' => now(),
                'rejection_reason' => null,
                'student_id' => $student->id,
            ]);

            $enrollment->paymentTransactions()->update([
                'student_id' => $student->id,
            ]);

            AuditLogService::record(
                action: 'enrollment.accepted',
                auditable: $enrollment,
                actor: $reviewer,
                oldValues: ['status' => EnrollmentStatus::Pending->value],
                newValues: ['status' => EnrollmentStatus::Accepted->value, 'student_id' => $student->id],
                branchId: $branch->id,
            );

            $enrollment->load(['branch', 'student.guardians']);

            Mail::to($enrollment->parent_email)->queue(new EnrollmentApplicationReviewedMail($enrollment));

            return $enrollment;
        });
    }

    /**
     * Reject a pending enrollment application with a reason.
     *
     * @throws ValidationException
     */
    public function reject(
        EnrollmentApplication $enrollment,
        User|Admin $reviewer,
        string $rejectionReason,
    ): EnrollmentApplication {
        if ($enrollment->status !== EnrollmentStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => ['Only pending enrollment applications can be rejected.'],
            ]);
        }

        $enrollment->update([
            'status' => EnrollmentStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_by_type' => $reviewer::class,
            'reviewed_at' => now(),
            'rejection_reason' => $rejectionReason,
        ]);

        AuditLogService::record(
            action: 'enrollment.rejected',
            auditable: $enrollment,
            actor: $reviewer,
            oldValues: ['status' => EnrollmentStatus::Pending->value],
            newValues: ['status' => EnrollmentStatus::Rejected->value, 'rejection_reason' => $rejectionReason],
            branchId: $enrollment->branch_id,
        );

        $enrollment->load('branch');

        Mail::to($enrollment->parent_email)->queue(new EnrollmentApplicationReviewedMail($enrollment));

        return $enrollment;
    }

    /**
     * Generate a unique admission number for the given branch: {BRANCH_CODE}/{YEAR}/{SEQUENCE}.
     */
    public function generateAdmissionNumber(Branch $branch): string
    {
        $year = now()->format('Y');
        $prefix = Str::upper($branch->code).'/'.$year.'/';

        $count = Student::withTrashed()
            ->where('branch_id', $branch->id)
            ->where('admission_number', 'like', $prefix.'%')
            ->count();

        do {
            $count++;
            $candidate = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        } while (Student::withTrashed()->where('admission_number', $candidate)->exists());

        return $candidate;
    }
}
