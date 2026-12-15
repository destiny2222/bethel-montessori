<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Classroom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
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
            'name' => 'Block A - Room 101',
            'room_number' => 'A101',
            'capacity' => 40,
            'is_active' => true,
        ];
    }
}
