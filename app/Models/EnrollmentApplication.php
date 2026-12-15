<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\Program;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\EnrollmentApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'branch_id',
    'application_number',
    'payment_token',
    'program',
    'surname',
    'first_name',
    'middle_name',
    'gender',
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
    'parent_name',
    'parent_email',
    'parent_phone',
    'occupation',
    'relationship',
    'parent_address',
    'status',
    'enrollment_fee_amount',
    'payment_status',
    'paid_at',
    'expires_at',
    'reviewed_by',
    'reviewed_by_type',
    'reviewed_at',
    'rejection_reason',
    'student_id',
])]
class EnrollmentApplication extends Model
{
    /** @use HasFactory<EnrollmentApplicationFactory> */
    use BelongsToBranch, HasFactory, HasUuids, SoftDeletes;

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => EnrollmentStatus::Pending->value,
        'enrollment_fee_amount' => 15000.00,
        'payment_status' => 'unpaid',
    ];

    protected static function booted(): void
    {
        static::creating(function (EnrollmentApplication $enrollment): void {
            if (empty($enrollment->application_number) && ! empty($enrollment->branch_id)) {
                $branch = Branch::query()->find($enrollment->branch_id);
                $code = $branch ? Str::upper($branch->code) : 'APP';
                $year = now()->format('Y');
                $prefix = "{$code}/APP/{$year}/";

                $count = static::withoutGlobalScopes()
                    ->withTrashed()
                    ->where('branch_id', $enrollment->branch_id)
                    ->where('application_number', 'like', $prefix.'%')
                    ->count();

                do {
                    $count++;
                    $candidate = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
                } while (static::withoutGlobalScopes()->withTrashed()->where('application_number', $candidate)->exists());

                $enrollment->application_number = $candidate;
            }

            if (empty($enrollment->payment_token)) {
                $enrollment->payment_token = Str::random(48);
            }

            if (empty($enrollment->expires_at)) {
                $enrollment->expires_at = now()->addHours(48);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'program' => Program::class,
            'status' => EnrollmentStatus::class,
            'enrollment_fee_amount' => 'decimal:2',
            'dob' => 'date',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The student created when this enrollment application was accepted.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * The reviewer (User or Admin) who accepted or rejected this application.
     */
    public function reviewer(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'reviewed_by_type', 'reviewed_by');
    }

    /**
     * Online payment transaction attempts for this enrollment application.
     */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
