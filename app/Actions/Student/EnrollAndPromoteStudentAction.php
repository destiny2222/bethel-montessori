<?php

namespace App\Actions\Student;

use App\Models\Student;
use App\Models\StudentClass;
use Illuminate\Support\Facades\DB;

class EnrollAndPromoteStudentAction
{
    /**
     * Assign a student to a class (and optional section) within an academic session.
     * Supports multiple classes per student in the same session if $markAsCurrent is controlled.
     */
    public function assignToClass(
        Student $student,
        string $academicSessionId,
        string $classModelId,
        ?string $sectionId = null,
        ?string $rollNumber = null,
        bool $markAsCurrent = true,
    ): StudentClass {
        return DB::transaction(function () use (
            $student,
            $academicSessionId,
            $classModelId,
            $sectionId,
            $rollNumber,
            $markAsCurrent,
        ): StudentClass {
            return StudentClass::query()->updateOrCreate(
                [
                    'academic_session_id' => $academicSessionId,
                    'student_id' => $student->id,
                    'class_model_id' => $classModelId,
                ],
                [
                    'branch_id' => $student->branch_id,
                    'section_id' => $sectionId,
                    'roll_number' => $rollNumber,
                    'status' => 'active',
                    'is_current' => $markAsCurrent,
                    'enrolled_at' => now(),
                ],
            )->load(['academicSession', 'classModel', 'section']);
        });
    }

    /**
     * Promote a student from their previous session enrollments into a target session, class, and section.
     */
    public function promote(
        Student $student,
        string $targetSessionId,
        string $targetClassId,
        ?string $targetSectionId = null,
        ?string $rollNumber = null,
    ): StudentClass {
        return DB::transaction(function () use (
            $student,
            $targetSessionId,
            $targetClassId,
            $targetSectionId,
            $rollNumber,
        ): StudentClass {
            StudentClass::query()
                ->where('student_id', $student->id)
                ->where('academic_session_id', '!=', $targetSessionId)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'status' => 'promoted',
                ]);

            return $this->assignToClass(
                $student,
                $targetSessionId,
                $targetClassId,
                $targetSectionId,
                $rollNumber,
                true,
            );
        });
    }
}
