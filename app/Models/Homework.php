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
    'academic_session_id',
    'class_model_id',
    'section_id',
    'subject_id',
    'staff_id',
    'title',
    'description',
    'homework_date',
    'submission_date',
    'max_marks',
    'original_filename',
    'file_path',
    'mime_type',
    'file_size',
])]
class Homework extends Model
{
    use BelongsToBranch, HasUuids, SoftDeletes;

    protected $table = 'homeworks';

    protected $attributes = [
        'max_marks' => 100,
    ];

    protected function casts(): array
    {
        return [
            'homework_date' => 'date',
            'submission_date' => 'date',
            'max_marks' => 'decimal:2',
            'file_size' => 'integer',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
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

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }
}
