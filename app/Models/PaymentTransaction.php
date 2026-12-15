<?php

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'branch_id',
    'enrollment_application_id',
    'invoice_id',
    'student_id',
    'payment_id',
    'provider',
    'reference',
    'provider_reference',
    'amount',
    'currency',
    'status',
    'checkout_url',
    'customer_email',
    'customer_name',
    'callback_url',
    'raw_response',
    'paid_at',
    'initiated_by',
])]
class PaymentTransaction extends Model
{
    use BelongsToBranch, HasUuids;

    protected $attributes = [
        'currency' => 'NGN',
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'amount' => 'decimal:2',
            'raw_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function enrollmentApplication(): BelongsTo
    {
        return $this->belongsTo(EnrollmentApplication::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
