<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Branch::query()->updateOrCreate(
            ['code' => 'gra'],
            [
                'name' => 'GRA Main Campus',
                'address' => '12 Reservation Road, GRA, Benin City',
                'phone' => '08001000001',
                'email' => 'gra@school.test',
                'features' => [
                    'online_enrollment' => true,
                    'online_exams' => true,
                    'certificates' => true,
                ],
                'is_main' => true,
                'is_active' => true,
            ],
        );

        Branch::query()->updateOrCreate(
            ['code' => 'aduwawa'],
            [
                'name' => 'Aduwawa Campus',
                'address' => '45 Auchi Road, Aduwawa, Benin City',
                'phone' => '08001000002',
                'email' => 'aduwawa@school.test',
                'features' => [
                    'online_enrollment' => true,
                    'online_exams' => true,
                    'certificates' => true,
                ],
                'is_main' => false,
                'is_active' => true,
            ],
        );
    }
}
