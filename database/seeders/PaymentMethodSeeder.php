<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['name' => 'Cash', 'code' => 'CASH'],
            ['name' => 'Bank Transfer', 'code' => 'BANK_TRANSFER'],
            ['name' => 'POS Terminal', 'code' => 'POS'],
            ['name' => 'Online Card Payment', 'code' => 'ONLINE_CARD'],
            ['name' => 'Paystack', 'code' => 'PAYSTACK'],
            ['name' => 'Flutterwave', 'code' => 'FLUTTERWAVE'],
            ['name' => 'Korapay', 'code' => 'KORAPAY'],
        ];

        $branches = Branch::query()->get();

        foreach ($branches as $branch) {
            foreach ($methods as $method) {
                PaymentMethod::withoutGlobalScopes()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'code' => $method['code'],
                    ],
                    [
                        'name' => $method['name'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
