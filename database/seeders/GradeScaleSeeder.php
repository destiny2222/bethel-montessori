<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\GradeScale;
use Illuminate\Database\Seeder;

class GradeScaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $scales = [
            ['grade' => 'A', 'min_score' => 70, 'max_score' => 100, 'grade_point' => 5.0, 'remark' => 'Excellent'],
            ['grade' => 'B', 'min_score' => 60, 'max_score' => 69.99, 'grade_point' => 4.0, 'remark' => 'Very Good'],
            ['grade' => 'C', 'min_score' => 50, 'max_score' => 59.99, 'grade_point' => 3.0, 'remark' => 'Good'],
            ['grade' => 'D', 'min_score' => 45, 'max_score' => 49.99, 'grade_point' => 2.0, 'remark' => 'Pass'],
            ['grade' => 'E', 'min_score' => 40, 'max_score' => 44.99, 'grade_point' => 1.0, 'remark' => 'Fair'],
            ['grade' => 'F', 'min_score' => 0, 'max_score' => 39.99, 'grade_point' => 0.0, 'remark' => 'Fail'],
        ];

        foreach (Branch::query()->get() as $branch) {
            foreach ($scales as $scale) {
                GradeScale::query()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'name' => 'Default Scale',
                        'grade' => $scale['grade'],
                    ],
                    [
                        'min_score' => $scale['min_score'],
                        'max_score' => $scale['max_score'],
                        'grade_point' => $scale['grade_point'],
                        'remark' => $scale['remark'],
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
