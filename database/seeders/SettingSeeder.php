<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['group' => 'general', 'key' => 'school_name', 'value' => 'Dexnovate Academy'],
            ['group' => 'general', 'key' => 'currency', 'value' => 'NGN'],
            ['group' => 'general', 'key' => 'timezone', 'value' => 'Africa/Lagos'],
            ['group' => 'academics', 'key' => 'attendance_mode', 'value' => 'both'],
            ['group' => 'exams', 'key' => 'default_mark_calculation', 'value' => ['mode' => 'sum']],
        ];

        $branches = Branch::query()->get();

        foreach ($branches as $branch) {
            foreach ($defaults as $setting) {
                Setting::withoutGlobalScopes()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'key' => $setting['key'],
                    ],
                    [
                        'group' => $setting['group'],
                        'value' => $setting['value'],
                    ],
                );
            }
        }
    }
}
