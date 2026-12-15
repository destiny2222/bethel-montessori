<?php

namespace App\Actions\Attendance;

use App\Models\StaffAttendance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MarkStaffAttendanceAction
{
    /**
     * Mark daily attendance for a batch of staff members.
     *
     * @param  array<int, array{staff_id: string, status: string, check_in_time?: string|null, check_out_time?: string|null, remarks?: string|null}>  $records
     * @return Collection<int, StaffAttendance>
     */
    public function handle(
        string $branchId,
        string $attendanceDate,
        array $records,
        ?string $markedBy = null,
    ): Collection {
        return DB::transaction(function () use (
            $branchId,
            $attendanceDate,
            $records,
            $markedBy,
        ): Collection {
            $savedIds = [];

            foreach ($records as $record) {
                $attendance = StaffAttendance::query()->updateOrCreate(
                    [
                        'staff_id' => $record['staff_id'],
                        'attendance_date' => $attendanceDate,
                    ],
                    [
                        'branch_id' => $branchId,
                        'status' => $record['status'],
                        'check_in_time' => $record['check_in_time'] ?? null,
                        'check_out_time' => $record['check_out_time'] ?? null,
                        'remarks' => $record['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ],
                );

                $savedIds[] = $attendance->id;
            }

            return StaffAttendance::query()
                ->with('staff')
                ->whereIn('id', $savedIds)
                ->get();
        });
    }
}
