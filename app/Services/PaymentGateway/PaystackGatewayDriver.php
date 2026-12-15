<?php

namespace App\Services\PaymentGateway;

use App\Models\PaymentGatewayConfig;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PaystackGatewayDriver implements PaymentGatewayDriverInterface
{
    public function initializePayment(PaymentTransaction $transaction, PaymentGatewayConfig $config): array
    {
        $secretKey = (string) ($config->secret_key ?: config('services.paystack.secret_key', ''));

        $response = Http::withToken($secretKey)
            ->acceptJson()
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $transaction->customer_email,
                'amount' => (int) round(((float) $transaction->amount) * 100),
                'currency' => $transaction->currency,
                'reference' => $transaction->reference,
                'callback_url' => $transaction->callback_url,
                'metadata' => [
                    'invoice_id' => $transaction->invoice_id,
                    'student_id' => $transaction->student_id,
                    'branch_id' => $transaction->branch_id,
                ],
            ]);

        $payload = $response->json() ?? [];

        if (! $response->successful() || empty($payload['data']['authorization_url'])) {
            throw ValidationException::withMessages([
                'provider' => [$payload['message'] ?? 'Unable to initialize payment with Paystack.'],
            ]);
        }

        return [
            'checkout_url' => (string) $payload['data']['authorization_url'],
            'provider_reference' => $payload['data']['access_code'] ?? $transaction->reference,
            'raw_response' => $payload,
        ];
    }

    public function verifyPayment(string $reference, PaymentGatewayConfig $config): array
    {
        $secretKey = (string) ($config->secret_key ?: config('services.paystack.secret_key', ''));

        $response = Http::withToken($secretKey)
            ->acceptJson()
            ->get("https://api.paystack.co/transaction/verify/{$reference}");

        $payload = $response->json() ?? [];

        if (! $response->successful() || empty($payload['data'])) {
            throw ValidationException::withMessages([
                'reference' => [$payload['message'] ?? 'Unable to verify payment with Paystack.'],
            ]);
        }

        $gatewayStatus = strtolower((string) ($payload['data']['status'] ?? 'pending'));
        $normalizedStatus = match ($gatewayStatus) {
            'success' => 'successful',
            'failed', 'reversed' => 'failed',
            'abandoned' => 'abandoned',
            default => 'pending',
        };

        $amount = round(((float) ($payload['data']['amount'] ?? 0)) / 100, 2);

        return [
            'status' => $normalizedStatus,
            'amount' => $amount,
            'provider_reference' => isset($payload['data']['id']) ? (string) $payload['data']['id'] : $reference,
            'raw_response' => $payload,
        ];
    }

    public function verifyWebhookSignature(Request $request, PaymentGatewayConfig $config): bool
    {
        $signature = (string) $request->header('x-paystack-signature', '');
        $secret = (string) ($config->webhook_secret ?: $config->secret_key ?: '');

        if ($signature === '' || $secret === '') {
            return false;
        }

        $computed = hash_hmac('sha512', $request->getContent(), $secret);

        return hash_equals($computed, $signature);
    }
}
