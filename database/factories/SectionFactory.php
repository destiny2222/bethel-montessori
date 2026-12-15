<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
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
            'class_model_id' => ClassModel::factory(),
            'class_teacher_id' => null,
            'name' => 'A',
            'capacity' => 35,
            'is_active' => true,
        ];
    }
}
