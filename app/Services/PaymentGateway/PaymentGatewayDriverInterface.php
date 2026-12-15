<?php

namespace App\Services\PaymentGateway;

use App\Models\PaymentGatewayConfig;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

interface PaymentGatewayDriverInterface
{
    /**
     * Initialize an online payment session with the provider.
     *
     * @return array{checkout_url: string, provider_reference: ?string, raw_response: array<string, mixed>}
     */
    public function initializePayment(PaymentTransaction $transaction, PaymentGatewayConfig $config): array;

    /**
     * Verify a transaction status by its reference with the provider.
     *
     * @return array{status: string, amount: float, provider_reference: ?string, raw_response: array<string, mixed>}
     */
    public function verifyPayment(string $reference, PaymentGatewayConfig $config): array;

    /**
     * Verify an incoming webhook request signature from the provider.
     */
    public function verifyWebhookSignature(Request $request, PaymentGatewayConfig $config): bool;
}
