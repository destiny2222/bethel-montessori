<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'branch_id',
    'online_exam_id',
    'student_id',
    'started_at',
    'submitted_at',
    'answers',
    'total_marks',
    'obtained_marks',
    'percentage',
    'is_passed',
    'status',
])]
class OnlineExamAttempt extends Model
{
    use BelongsToBranch, HasUuids;

    protected $attributes = [
        'total_marks' => 0,
        'obtained_marks' => 0,
        'percentage' => 0,
        'is_passed' => false,
        'status' => 'in_progress',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'answers' => 'array',
            'total_marks' => 'decimal:2',
            'obtained_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    public function onlineExam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
