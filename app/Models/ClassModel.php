<?php

namespace App\Models;

use App\Enums\Program;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\ClassModelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'program',
    'name',
    'code',
    'level',
    'is_active',
])]
class ClassModel extends Model
{
    /** @use HasFactory<ClassModelFactory> */
    use BelongsToBranch, HasFactory, HasUuids, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'classes';

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'level' => 1,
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
            'program' => Program::class,
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Sections belonging to this class.
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    /**
     * Subjects assigned to this class.
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'class_subject')->withTimestamps();
    }

    /**
     * Student enrollment records for this class.
     */
    public function studentClasses(): HasMany
    {
        return $this->hasMany(StudentClass::class);
    }
}
