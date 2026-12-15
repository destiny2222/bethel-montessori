<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Database\Factories\SectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'class_model_id',
    'class_teacher_id',
    'name',
    'capacity',
    'is_active',
])]
class Section extends Model
{
    /** @use HasFactory<SectionFactory> */
    use BelongsToBranch, HasFactory, HasUuids, SoftDeletes;

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The class this section belongs to.
     */
    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class);
    }

    /**
     * The staff member assigned as class teacher for this section.
     */
    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'class_teacher_id');
    }

    /**
     * Student enrollments in this section.
     */
    public function studentClasses(): HasMany
    {
        return $this->hasMany(StudentClass::class);
    }
}
