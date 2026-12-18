<?php

namespace Database\Seeders;

use App\Models\AdmissionProgram;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class AdmissionProgramSeeder extends Seeder
{
    /**
     * Seed the default admission programs for every branch.
     */
    public function run(): void
    {
        foreach (Branch::query()->get() as $branch) {
            foreach (AdmissionProgram::defaultDefinitions() as $code => $program) {
                AdmissionProgram::query()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'code' => $code,
                    ],
                    [
                        ...$program,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
