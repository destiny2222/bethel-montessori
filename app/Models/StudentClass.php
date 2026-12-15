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
    'student_id',
    'class_model_id',
    'section_id',
    'roll_number',
    'status',
    'is_current',
    'enrolled_at',
])]
class StudentClass extends Model
{
    use BelongsToBranch, HasUuids;

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'is_current' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'enrolled_at' => 'datetime',
        ];
    }

    /**
     * The academic session for this enrollment.
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * The student enrolled.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * The class enrolled in.
     */
    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class);
    }

    /**
     * The section enrolled in.
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}
