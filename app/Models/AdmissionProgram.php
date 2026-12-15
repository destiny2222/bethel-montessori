<?php

namespace App\Models;

use Database\Factories\AdmissionProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'name',
    'code',
    'age_range',
    'fee_amount',
    'description',
    'sort_order',
    'is_active',
])]
class AdmissionProgram extends Model
{
    /** @use HasFactory<AdmissionProgramFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $attributes = [
        'is_active' => true,
        'sort_order' => 0,
        'fee_amount' => 0.00,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee_amount' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Campus / Branch that this program belongs to (null if global).
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Scope query to only active programs.
     *
     * @param  Builder<AdmissionProgram>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Scope query for a specific branch (or global null branch).
     *
     * @param  Builder<AdmissionProgram>  $query
     */
    public function scopeForBranch(Builder $query, ?string $branchId = null): void
    {
        if ($branchId) {
            $query->where(function (Builder $q) use ($branchId): void {
                $q->where('branch_id', $branchId)
                    ->orWhereNull('branch_id');
            });
        }
    }

    /**
     * Get formatted fee with currency symbol.
     */
    public function getFormattedFeeAttribute(): string
    {
        $currency = Setting::withoutGlobalScopes()
            ->where('branch_id', $this->branch_id)
            ->where('key', 'currency')
            ->value('value') ?? '₦';

        $symbol = ($currency === 'NGN' || $currency === 'NGN ' || $currency === '₦') ? '₦' : ($currency.' ');

        return $symbol.number_format((float) $this->fee_amount);
    }
}
