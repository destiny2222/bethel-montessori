<?php

namespace App\Http\Resources;

use App\Models\EnrollmentApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EnrollmentApplication
 */
class EnrollmentApplicationResource extends JsonResource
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
            'application_number' => $this->application_number,
            'payment_token' => $this->payment_token,
            'program' => $this->program?->value ?? $this->program,
            'surname' => $this->surname,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'gender' => $this->gender,
            'dob' => $this->dob?->toDateString(),
            'place_of_birth' => $this->place_of_birth,
            'address' => $this->address,
            'state_of_origin' => $this->state_of_origin,
            'lga' => $this->lga,
            'religion' => $this->religion,
            'previous_school' => $this->previous_school,
            'last_class_passed' => $this->last_class_passed,
            'blood_group' => $this->blood_group,
            'genotype' => $this->genotype,
            'medical_conditions' => $this->medical_conditions,
            'allergies' => $this->allergies,
            'parent_name' => $this->parent_name,
            'parent_email' => $this->parent_email,
            'parent_phone' => $this->parent_phone,
            'occupation' => $this->occupation,
            'relationship' => $this->relationship,
            'parent_address' => $this->parent_address,
            'status' => $this->status?->value ?? $this->status,
            'enrollment_fee_amount' => $this->enrollment_fee_amount,
            'payment_status' => $this->payment_status,
            'paid_at' => $this->paid_at?->toISOString(),
            'expires_at' => $this->expires_at?->toISOString(),
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'student_id' => $this->student_id,
            'branch' => $this->whenLoaded('branch', fn () => (new BranchResource($this->branch))->resolve($request)),
            'student' => $this->whenLoaded('student', fn () => (new StudentResource($this->student))->resolve($request)),
            'payment_transactions' => PaymentTransactionResource::collection($this->whenLoaded('paymentTransactions')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
