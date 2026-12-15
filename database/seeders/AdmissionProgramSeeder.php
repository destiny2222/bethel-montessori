<?php

namespace Database\Seeders;

use App\Models\AdmissionProgram;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class AdmissionProgramSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPrograms = [
            [
                'code' => 'nursery',
                'name' => 'Early Years & Nursery',
                'age_range' => '1.5 – 5 Years',
                'fee_amount' => 20000.00,
                'description' => 'Montessori-inspired foundational early childhood development.',
                'sort_order' => 1,
            ],
            [
                'code' => 'primary',
                'name' => 'Primary Education',
                'age_range' => '5 – 11 Years',
                'fee_amount' => 25000.00,
                'description' => 'Comprehensive primary school curriculum with STEM & creative arts.',
                'sort_order' => 2,
            ],
            [
                'code' => 'secondary',
                'name' => 'Secondary College',
                'age_range' => '11 – 17 Years',
                'fee_amount' => 30000.00,
                'description' => 'Rigorous college-preparatory junior and senior secondary education.',
                'sort_order' => 3,
            ],
        ];

        // Seed global defaults (branch_id = null)
        $branches = Branch::query()->get();
        foreach ($branches as $branch) {
            foreach ($defaultPrograms as $prog) {
                AdmissionProgram::query()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'code' => $prog['code'],
                    ],
                    [
                        'name' => $prog['name'],
                        'age_range' => $prog['age_range'],
                        'fee_amount' => $prog['fee_amount'],
                        'description' => $prog['description'],
                        'sort_order' => $prog['sort_order'],
                        'is_active' => true,
                    ],
                );
            }
        }

        // Also seed branch-specific instances if branches exist
        // $branches = Branch::query()->get();
        // foreach ($branches as $branch) {
        //     foreach ($defaultPrograms as $prog) {
        //         AdmissionProgram::query()->updateOrCreate(
        //             [
        //                 'branch_id' => $branch->id,
        //                 'code' => $prog['code'],
        //             ],
        //             [
        //                 'name' => $prog['name'],
        //                 'age_range' => $prog['age_range'],
        //                 'fee_amount' => $prog['fee_amount'],
        //                 'description' => $prog['description'],
        //                 'sort_order' => $prog['sort_order'],
        //                 'is_active' => true,
        //             ],
        //         );
        //     }
        // }
    }
}
