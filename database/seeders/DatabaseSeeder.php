<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            BranchSeeder::class,
            AdminSeeder::class,
            AcademicSessionSeeder::class,
            GradeScaleSeeder::class,
            PaymentMethodSeeder::class,
            SettingSeeder::class,
            AdmissionProgramSeeder::class,
        ]);

        $graBranch = Branch::query()->where('code', 'gra')->first();
        $allBranchIds = Branch::query()->pluck('id')->all();

        $superAdminUser = User::query()->updateOrCreate(
            ['email' => 'superadmin@school.test'],
            [
                'name' => 'System Super Admin',
                'phone' => '08000000001',
                'branch_id' => $graBranch?->id,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ],
        );

        $superAdminUser->syncRoles(['super_admin']);
        if ($allBranchIds !== []) {
            $superAdminUser->branches()->sync($allBranchIds);
        }
    }
}
