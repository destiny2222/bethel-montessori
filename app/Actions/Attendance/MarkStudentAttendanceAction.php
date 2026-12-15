<?php

namespace App\Actions\Attendance;

use App\Models\StudentAttendance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MarkStudentAttendanceAction
{
    /**
     * Mark daily or subject-wise attendance for a batch of students.
     *
     * @param  array<int, array{student_id: string, status: string, remarks?: string|null}>  $records
     * @return Collection<int, StudentAttendance>
     */
    public function handle(
        string $branchId,
        string $academicSessionId,
        string $classModelId,
        ?string $sectionId,
        ?string $subjectId,
        string $attendanceDate,
        array $records,
        ?string $markedBy = null,
    ): Collection {
        return DB::transaction(function () use (
            $branchId,
            $academicSessionId,
            $classModelId,
            $sectionId,
            $subjectId,
            $attendanceDate,
            $records,
            $markedBy,
        ): Collection {
            $savedIds = [];

            foreach ($records as $record) {
                $attendance = StudentAttendance::query()->updateOrCreate(
                    [
                        'branch_id' => $branchId,
                        'academic_session_id' => $academicSessionId,
                        'class_model_id' => $classModelId,
                        'subject_id' => $subjectId,
                        'student_id' => $record['student_id'],
                        'attendance_date' => $attendanceDate,
                    ],
                    [
                        'section_id' => $sectionId,
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ],
                );

                $savedIds[] = $attendance->id;
            }

            return StudentAttendance::query()
                ->with(['student', 'subject'])
                ->whereIn('id', $savedIds)
                ->get();
        });
    }
}
