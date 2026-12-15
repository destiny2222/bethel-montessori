<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'branch_id',
    'group',
    'key',
    'value',
])]
class Setting extends Model
{
    use BelongsToBranch, HasUuids;

    protected $attributes = [
        'group' => 'general',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
