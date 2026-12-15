<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id',
    'name',
    'code',
    'discount_type',
    'value',
    'description',
    'is_active',
])]
class FeeDiscount extends Model
{
    use BelongsToBranch, HasUuids, SoftDeletes;

    protected $attributes = [
        'discount_type' => 'fixed',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Compute the discount amount for a given subtotal.
     */
    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discount_type === 'percentage') {
            return round(min($subtotal, ($subtotal * (float) $this->value) / 100), 2);
        }

        return round(min($subtotal, (float) $this->value), 2);
    }
}
