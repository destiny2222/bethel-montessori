<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUuids, Notifiable, SoftDeletes;

    /**
     * Default guard for Spatie Permission checks so User and Admin share role/permission definitions.
     */
    protected string $guard_name = 'web';

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'admin',
        'image' => 'avatar.png',
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'image',
        'role',
        'branch_id',
        'is_active',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The admin's currently active branch.
     */
    public function currentBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * All branches explicitly assigned to this admin.
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'admin_branch')->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin' || $this->hasRole('super_admin');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->hasRole('school_admin');
    }

    /**
     * Determine if the admin can access the given branch.
     */
    public function canAccessBranch(Branch|string $branch): bool
    {
        $branchModel = $branch instanceof Branch
            ? $branch
            : Branch::query()->find($branch);

        if (! $branchModel || ! $branchModel->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->branch_id === $branchModel->id) {
            return true;
        }

        return $this->branches()->whereKey($branchModel->id)->exists();
    }

    /**
     * Get all active branches accessible to this admin.
     *
     * @return Collection<int, Branch>
     */
    public function accessibleBranches(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Branch::query()->active()->get();
        }

        return $this->branches()->active()->get();
    }
}
