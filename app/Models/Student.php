<?php

namespace App\Models;

use App\Enums\Program;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'user_id',
    'admission_number',
    'program',
    'surname',
    'first_name',
    'middle_name',
    'gender',
    'profile_picture',
    'dob',
    'place_of_birth',
    'address',
    'state_of_origin',
    'lga',
    'religion',
    'previous_school',
    'last_class_passed',
    'blood_group',
    'genotype',
    'medical_conditions',
    'allergies',
    'status',
    'admitted_at',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use BelongsToBranch, HasFactory, HasUuids, SoftDeletes;

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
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
            'dob' => 'date',
            'admitted_at' => 'date',
        ];
    }

    /**
     * Get the student's full name.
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
     * Get public URL for the student's profile picture or passport.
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
     * The user account associated with this student.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Guardians linked to this student.
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    /**
     * The enrollment application that created this student, if any.
     */
    public function enrollmentApplication(): HasOne
    {
        return $this->hasOne(EnrollmentApplication::class);
    }

    /**
     * All class enrollment records for this student across academic sessions.
     */
    public function studentClasses(): HasMany
    {
        return $this->hasMany(StudentClass::class);
    }

    /**
     * Classes this student is or has been enrolled in.
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(ClassModel::class, 'student_classes')
            ->withPivot(['id', 'branch_id', 'academic_session_id', 'section_id', 'roll_number', 'status', 'is_current', 'enrolled_at'])
            ->withTimestamps();
    }
}
