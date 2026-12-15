<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'exam_id',
    'class_model_id',
    'section_id',
    'subject_id',
    'classroom_id',
    'exam_date',
    'start_time',
    'end_time',
    'max_ca_marks',
    'max_exam_marks',
    'pass_marks',
])]
class ExamSchedule extends Model
{
    use BelongsToBranch, HasUuids, SoftDeletes;

    protected $attributes = [
        'max_ca_marks' => 40,
        'max_exam_marks' => 60,
        'pass_marks' => 40,
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'max_ca_marks' => 'decimal:2',
            'max_exam_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ExamAttendance::class);
    }
}
