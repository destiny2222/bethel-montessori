<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Branch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('ADMIN_INITIAL_EMAIL', 'admin@gmail.com');
        $password = env('ADMIN_INITIAL_PASSWORD');

        if (empty($password)) {
            $password = app()->environment(['local', 'testing']) ? 'admin123' : Str::password(20);
        }

        $mainBranch = Branch::query()->where('code', 'gra')->first()
            ?? Branch::query()->where('is_main', true)->first();

        $admin = Admin::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Administrator',
                'phone' => env('ADMIN_INITIAL_PHONE', '08079730678'),
                'role' => 'super_admin',
                'branch_id' => $mainBranch?->id,
                'is_active' => true,
                'password' => Hash::make($password),
            ],
        );

        if (RolePermissionSeeder::class) {
            $admin->syncRoles(['super_admin']);
        }

        $branchIds = Branch::query()->pluck('id')->all();
        if ($branchIds !== []) {
            $admin->branches()->sync($branchIds);
        }
    }
}
