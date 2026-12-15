<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'branch_id',
    'academic_session_id',
    'staff_id',
    'class_model_id',
    'section_id',
    'subject_id',
])]
class TeacherSubject extends Model
{
    use BelongsToBranch, HasUuids;

    /**
     * The academic session for this teacher assignment.
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * The teacher (staff) assigned.
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    /**
     * The class assigned.
     */
    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class);
    }

    /**
     * The section assigned (optional).
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * The subject assigned.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
