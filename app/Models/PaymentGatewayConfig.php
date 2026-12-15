<?php

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'branch_id',
    'provider',
    'is_enabled',
    'is_default',
    'mode',
    'public_key',
    'secret_key',
    'webhook_secret',
    'meta',
])]
class PaymentGatewayConfig extends Model
{
    use BelongsToBranch, HasUuids;

    protected $attributes = [
        'is_enabled' => false,
        'is_default' => false,
        'mode' => 'test',
    ];

    protected $hidden = [
        'secret_key',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'secret_key' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'meta' => 'array',
        ];
    }
}
