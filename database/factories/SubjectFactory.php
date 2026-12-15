<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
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
            'name' => 'Mathematics',
            'code' => Str::upper($this->faker->unique()->lexify('SUB-???')),
            'type' => 'theory',
            'is_optional' => false,
            'is_active' => true,
        ];
    }
}
