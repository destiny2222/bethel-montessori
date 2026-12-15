<?php

namespace App\Http\Resources;

use App\Models\StaffAttendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StaffAttendance
 */
class StaffAttendanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'staff_id' => $this->staff_id,
            'attendance_date' => $this->attendance_date?->toDateString(),
            'status' => $this->status?->value ?? $this->status,
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'remarks' => $this->remarks,
            'marked_by' => $this->marked_by,
            'staff' => $this->whenLoaded('staff', fn () => (new StaffResource($this->staff))->resolve($request)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
