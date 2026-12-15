<?php

namespace App\Models;

use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code',
    'name',
    'address',
    'phone',
    'email',
    'features',
    'is_main',
    'is_active',
])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_main' => false,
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
            'features' => 'array',
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope query to active branches.
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Users that have access to this branch.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'branch_user')->withTimestamps();
    }

    /**
     * Admins that have access to this branch.
     */
    public function admins(): BelongsToMany
    {
        return $this->belongsToMany(Admin::class, 'admin_branch')->withTimestamps();
    }

    /**
     * Students belonging to this branch.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class)->withoutGlobalScopes();
    }

    /**
     * Staff members belonging to this branch.
     */
    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class)->withoutGlobalScopes();
    }

    /**
     * Settings belonging to this branch.
     */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class)->withoutGlobalScopes();
    }

    /**
     * Admission programs belonging to this branch.
     */
    public function admissionPrograms(): HasMany
    {
        return $this->hasMany(AdmissionProgram::class)->withoutGlobalScopes();
    }
}
