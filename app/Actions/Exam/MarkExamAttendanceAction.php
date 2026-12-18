<?php

namespace App\Actions\Exam;

use App\Models\ExamAttendance;
use App\Models\ExamSchedule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MarkExamAttendanceAction
{
    /**
     * Record (or correct) attendance for a batch of students sitting an exam paper.
     *
     * @param  array<int, array{student_id: string, status: string, remarks?: string|null}>  $records
     * @return Collection<int, ExamAttendance>
     */
    public function handle(ExamSchedule $examSchedule, array $records, ?string $markedBy = null): Collection
    {
        return DB::transaction(function () use ($examSchedule, $records, $markedBy): Collection {
            $savedIds = [];

            foreach ($records as $record) {
                $attendance = ExamAttendance::query()->updateOrCreate(
                    [
                        'exam_schedule_id' => $examSchedule->id,
                        'student_id' => $record['student_id'],
                    ],
                    [
                        'branch_id' => $examSchedule->branch_id,
                        'status' => $record['status'],
                        'remarks' => $record['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ],
                );

                $savedIds[] = $attendance->id;
            }

            return ExamAttendance::query()
                ->with('student')
                ->whereIn('id', $savedIds)
                ->get();
        });
    }
}
