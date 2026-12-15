<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'branch_id',
    'staff_id',
    'attendance_date',
    'status',
    'check_in_time',
    'check_out_time',
    'remarks',
    'marked_by',
])]
class StaffAttendance extends Model
{
    use BelongsToBranch, HasUuids;

    protected $attributes = [
        'status' => AttendanceStatus::Present->value,
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'status' => AttendanceStatus::class,
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
