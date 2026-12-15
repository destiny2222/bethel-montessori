<?php

namespace Database\Seeders;

use App\Enums\Program;
use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Classroom;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class AcademicSessionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = Branch::query()->get();

        foreach ($branches as $branch) {
            AcademicSession::query()->updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'name' => '2026/2027',
                    'term' => 'First Term',
                ],
                [
                    'start_date' => '2026-09-07',
                    'end_date' => '2026-12-18',
                    'is_current' => true,
                    'is_active' => true,
                ],
            );

            $math = Subject::query()->updateOrCreate(
                ['branch_id' => $branch->id, 'code' => 'MTH101'],
                ['name' => 'Mathematics', 'type' => 'theory', 'is_optional' => false, 'is_active' => true],
            );

            $eng = Subject::query()->updateOrCreate(
                ['branch_id' => $branch->id, 'code' => 'ENG101'],
                ['name' => 'English Language', 'type' => 'theory', 'is_optional' => false, 'is_active' => true],
            );

            $jss1 = ClassModel::query()->updateOrCreate(
                ['branch_id' => $branch->id, 'code' => 'JSS1'],
                ['program' => Program::Secondary, 'name' => 'JSS 1', 'level' => 1, 'is_active' => true],
            );

            $jss1->subjects()->syncWithoutDetaching([$math->id, $eng->id]);

            Section::query()->updateOrCreate(
                ['branch_id' => $branch->id, 'class_model_id' => $jss1->id, 'name' => 'A'],
                ['capacity' => 35, 'is_active' => true],
            );

            Classroom::query()->updateOrCreate(
                ['branch_id' => $branch->id, 'room_number' => 'A101'],
                ['name' => 'Block A - Room 101', 'capacity' => 40, 'is_active' => true],
            );
        }
    }
}
