<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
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
            'employee_number' => 'STF/'.now()->format('Y').'/'.Str::upper($this->faker->unique()->bothify('####??')),
            'surname' => $this->faker->lastName(),
            'first_name' => $this->faker->firstName(),
            'middle_name' => $this->faker->optional()->firstName(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->numerify('080########'),
            'gender' => $this->faker->randomElement(['male', 'female']),
            'dob' => $this->faker->date('Y-m-d', '-25 years'),
            'designation' => 'Senior Teacher',
            'department' => 'Sciences',
            'qualification' => 'B.Ed',
            'joined_at' => now()->subYear()->toDateString(),
            'address' => $this->faker->address(),
            'is_active' => true,
        ];
    }
}
