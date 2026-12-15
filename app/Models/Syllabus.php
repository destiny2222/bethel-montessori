<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'academic_session_id',
    'class_model_id',
    'subject_id',
    'title',
    'description',
    'original_filename',
    'file_path',
    'mime_type',
    'file_size',
])]
class Syllabus extends Model
{
    use BelongsToBranch, HasUuids, SoftDeletes;

    protected $table = 'syllabi';

    protected function casts(): array
    {
        return [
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

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
