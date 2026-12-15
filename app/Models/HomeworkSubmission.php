<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'branch_id',
    'homework_id',
    'student_id',
    'content',
    'original_filename',
    'file_path',
    'mime_type',
    'file_size',
    'submitted_at',
    'marks_obtained',
    'evaluation_remarks',
    'evaluated_by',
    'evaluated_at',
    'status',
])]
class HomeworkSubmission extends Model
{
    use BelongsToBranch, HasUuids;

    protected $attributes = [
        'status' => 'submitted',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'evaluated_at' => 'datetime',
            'marks_obtained' => 'decimal:2',
            'file_size' => 'integer',
        ];
    }

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
