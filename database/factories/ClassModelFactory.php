<?php

namespace Database\Factories;

use App\Enums\Program;
use App\Models\Branch;
use App\Models\ClassModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassModel>
 */
class ClassModelFactory extends Factory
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
            'program' => Program::Secondary,
            'name' => 'JSS 1',
            'code' => 'JSS1',
            'level' => 1,
            'is_active' => true,
        ];
    }
}
