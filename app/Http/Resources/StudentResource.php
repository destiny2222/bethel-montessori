<?php

namespace App\Http\Resources;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Student
 */
class StudentResource extends JsonResource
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
            'user_id' => $this->user_id,
            'admission_number' => $this->admission_number,
            'program' => $this->program?->value ?? $this->program,
            'surname' => $this->surname,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'full_name' => $this->full_name,
            'gender' => $this->gender,
            'profile_picture' => $this->profile_picture,
            'profile_picture_url' => $this->profile_picture_url,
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
            'status' => $this->status,
            'admitted_at' => $this->admitted_at?->toDateString(),
            'branch' => $this->whenLoaded('branch', fn () => (new BranchResource($this->branch))->resolve($request)),
            'guardians' => $this->whenLoaded('guardians', fn () => GuardianResource::collection($this->guardians)->resolve($request)),
            'student_classes' => $this->whenLoaded('studentClasses', fn () => StudentClassResource::collection($this->studentClasses)->resolve($request)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
