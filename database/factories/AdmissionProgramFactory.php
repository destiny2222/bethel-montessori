<?php

namespace Database\Factories;

use App\Models\AdmissionProgram;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AdmissionProgram>
 */
class AdmissionProgramFactory extends Factory
{
    protected $model = AdmissionProgram::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // $name = fake()->unique()->randomElement([
        //     'Early Years & Nursery',
        //     'Primary Education',
        //     'Junior Secondary School',
        //     'Senior Secondary College',
        //     'Creche & Toddler Daycare',
        //     'Cambridge A-Level Program',
        // ]);

        // return [
        //     'branch_id' => Branch::factory(),
        //     'name' => $name,
        //     'code' => Str::slug($name),
        //     'age_range' => fake()->randomElement(['1.5 – 5 Years', '5 – 11 Years', '11 – 17 Years']),
        //     'fee_amount' => fake()->randomElement([20000, 25000, 30000, 35000, 50000]),
        //     'description' => fake()->sentence(),
        //     'sort_order' => fake()->numberBetween(0, 10),
        //     'is_active' => true,
        // ];
    }
}
