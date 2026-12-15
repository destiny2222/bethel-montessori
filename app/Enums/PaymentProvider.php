<?php

namespace App\Enums;

enum PaymentProvider: string
{
    case Paystack = 'paystack';
    case Flutterwave = 'flutterwave';
    case Korapay = 'korapay';

    public function label(): string
    {
        return match ($this) {
            self::Paystack => 'Paystack',
            self::Flutterwave => 'Flutterwave',
            self::Korapay => 'Korapay',
        };
    }

    public function paymentMethodCode(): string
    {
        return match ($this) {
            self::Paystack => 'PAYSTACK',
            self::Flutterwave => 'FLUTTERWAVE',
            self::Korapay => 'KORAPAY',
        };
    }
}
