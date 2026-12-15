<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'name',
    'code',
    'type',
    'is_optional',
    'is_active',
])]
class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use BelongsToBranch, HasFactory, HasUuids, SoftDeletes;

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'theory',
        'is_optional' => false,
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
            'is_optional' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Classes offering this subject.
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(ClassModel::class, 'class_subject')->withTimestamps();
    }
}
