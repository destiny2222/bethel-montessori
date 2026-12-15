<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'user_id',
    'employee_number',
    'surname',
    'first_name',
    'middle_name',
    'email',
    'phone',
    'gender',
    'profile_picture',
    'dob',
    'designation',
    'department',
    'qualification',
    'joined_at',
    'address',
    'is_active',
])]
class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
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
            'dob' => 'date',
            'joined_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the staff member's full name.
     */
    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->surname, $this->first_name, $this->middle_name])));
    }

    /**
     * Alias for profile picture (passport photo).
     */
    public function getPassportAttribute(): ?string
    {
        return $this->profile_picture;
    }

    /**
     * Set passport photo attribute.
     */
    public function setPassportAttribute(?string $value): void
    {
        $this->attributes['profile_picture'] = $value;
    }

    /**
     * Get public URL for the staff member's profile picture or passport.
     */
    public function getProfilePictureUrlAttribute(): ?string
    {
        if (! $this->profile_picture) {
            return null;
        }

        if (str_starts_with($this->profile_picture, 'http://') || str_starts_with($this->profile_picture, 'https://')) {
            return $this->profile_picture;
        }

        return asset('storage/'.ltrim($this->profile_picture, '/'));
    }

    /**
     * User account linked to this staff member.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Subject assignments for this staff member.
     */
    public function teacherSubjects(): HasMany
    {
        return $this->hasMany(TeacherSubject::class);
    }

    /**
     * Sections where this staff member is the class teacher.
     */
    public function sectionsManaged(): HasMany
    {
        return $this->hasMany(Section::class, 'class_teacher_id');
    }
}
