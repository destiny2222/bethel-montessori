<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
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
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->numerify('080########'),
            'occupation' => $this->faker->jobTitle(),
            'relationship' => $this->faker->randomElement(['father', 'mother', 'guardian']),
            'address' => $this->faker->address(),
            'is_active' => true,
        ];
    }
}
