<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Enums\Program;
use App\Models\Branch;
use App\Models\EnrollmentApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentApplication>
 */
class EnrollmentApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'program' => $this->faker->randomElement(Program::cases()),
            'surname' => $this->faker->lastName(),
            'first_name' => $this->faker->firstName(),
            'middle_name' => $this->faker->optional()->firstName(),
            'gender' => $this->faker->randomElement(['male', 'female']),
            'dob' => $this->faker->date('Y-m-d', '-7 years'),
            'place_of_birth' => $this->faker->city(),
            'address' => $this->faker->address(),
            'state_of_origin' => 'Edo',
            'lga' => 'Oredo',
            'religion' => 'Christianity',
            'previous_school' => $this->faker->company().' Academy',
            'last_class_passed' => 'Primary 2',
            'blood_group' => 'O+',
            'genotype' => 'AA',
            'medical_conditions' => null,
            'allergies' => null,
            'parent_name' => $this->faker->name(),
            'parent_email' => $this->faker->safeEmail(),
            'parent_phone' => $this->faker->numerify('080########'),
            'occupation' => $this->faker->jobTitle(),
            'relationship' => 'father',
            'parent_address' => $this->faker->address(),
            'status' => EnrollmentStatus::Pending,
        ];
    }
}
