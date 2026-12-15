<?php

namespace Database\Factories;

use App\Enums\Program;
use App\Models\Branch;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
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
            'user_id' => null,
            'admission_number' => 'ADM/'.now()->format('Y').'/'.Str::upper($this->faker->unique()->bothify('####??')),
            'program' => $this->faker->randomElement(Program::cases()),
            'surname' => $this->faker->lastName(),
            'first_name' => $this->faker->firstName(),
            'middle_name' => $this->faker->optional()->firstName(),
            'gender' => $this->faker->randomElement(['male', 'female']),
            'dob' => $this->faker->date('Y-m-d', '-6 years'),
            'place_of_birth' => $this->faker->city(),
            'address' => $this->faker->address(),
            'state_of_origin' => 'Edo',
            'lga' => 'Oredo',
            'religion' => $this->faker->randomElement(['Christianity', 'Islam']),
            'previous_school' => $this->faker->optional()->company().' School',
            'last_class_passed' => 'Primary 3',
            'blood_group' => $this->faker->randomElement(['O+', 'A+', 'B+', 'AB+']),
            'genotype' => $this->faker->randomElement(['AA', 'AS']),
            'medical_conditions' => null,
            'allergies' => null,
            'status' => 'active',
            'admitted_at' => now()->toDateString(),
        ];
    }
}
