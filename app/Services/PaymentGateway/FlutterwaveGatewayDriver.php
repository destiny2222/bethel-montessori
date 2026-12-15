<?php

namespace App\Services\PaymentGateway;

use App\Models\PaymentGatewayConfig;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class FlutterwaveGatewayDriver implements PaymentGatewayDriverInterface
{
    public function initializePayment(PaymentTransaction $transaction, PaymentGatewayConfig $config): array
    {
        $secretKey = (string) ($config->secret_key ?: config('services.flutterwave.secret_key', ''));

        $response = Http::withToken($secretKey)
            ->acceptJson()
            ->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref' => $transaction->reference,
                'amount' => (float) $transaction->amount,
                'currency' => $transaction->currency,
                'redirect_url' => $transaction->callback_url,
                'customer' => [
                    'email' => $transaction->customer_email,
                    'name' => $transaction->customer_name,
                ],
                'meta' => [
                    'invoice_id' => $transaction->invoice_id,
                    'student_id' => $transaction->student_id,
                    'branch_id' => $transaction->branch_id,
                ],
            ]);

        $payload = $response->json() ?? [];

        if (! $response->successful() || empty($payload['data']['link'])) {
            throw ValidationException::withMessages([
                'provider' => [$payload['message'] ?? 'Unable to initialize payment with Flutterwave.'],
            ]);
        }

        return [
            'checkout_url' => (string) $payload['data']['link'],
            'provider_reference' => $transaction->reference,
            'raw_response' => $payload,
        ];
    }

    public function verifyPayment(string $reference, PaymentGatewayConfig $config): array
    {
        $secretKey = (string) ($config->secret_key ?: config('services.flutterwave.secret_key', ''));

        $response = Http::withToken($secretKey)
            ->acceptJson()
            ->get('https://api.flutterwave.com/v3/transactions/verify_by_reference', [
                'tx_ref' => $reference,
            ]);

        $payload = $response->json() ?? [];

        if (! $response->successful() || empty($payload['data'])) {
            throw ValidationException::withMessages([
                'reference' => [$payload['message'] ?? 'Unable to verify payment with Flutterwave.'],
            ]);
        }

        $gatewayStatus = strtolower((string) ($payload['data']['status'] ?? 'pending'));
        $normalizedStatus = match ($gatewayStatus) {
            'successful', 'completed' => 'successful',
            'failed', 'cancelled' => 'failed',
            default => 'pending',
        };

        $amount = round((float) ($payload['data']['amount'] ?? 0), 2);

        return [
            'status' => $normalizedStatus,
            'amount' => $amount,
            'provider_reference' => isset($payload['data']['flw_ref'])
                ? (string) $payload['data']['flw_ref']
                : (isset($payload['data']['id']) ? (string) $payload['data']['id'] : $reference),
            'raw_response' => $payload,
        ];
    }

    public function verifyWebhookSignature(Request $request, PaymentGatewayConfig $config): bool
    {
        $signature = (string) $request->header('verif-hash', '');
        $secret = (string) ($config->webhook_secret ?: $config->secret_key ?: '');

        if ($signature === '' || $secret === '') {
            return false;
        }

        return hash_equals($secret, $signature);
    }
}
