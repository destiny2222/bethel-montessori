<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'class_model_id',
    'subject_id',
    'type',
    'question_text',
    'marks',
    'correct_answer',
    'explanation',
    'created_by',
])]
class Question extends Model
{
    use BelongsToBranch, HasUuids, SoftDeletes;

    protected $attributes = [
        'marks' => 1,
    ];

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'marks' => 'decimal:2',
        ];
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
    }

    public function onlineExams(): BelongsToMany
    {
        return $this->belongsToMany(OnlineExam::class, 'online_exam_question')->withTimestamps();
    }
}
