<?php

namespace App\Services\PaymentGateway;

use App\Models\PaymentGatewayConfig;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class KorapayGatewayDriver implements PaymentGatewayDriverInterface
{
    public function initializePayment(PaymentTransaction $transaction, PaymentGatewayConfig $config): array
    {
        $secretKey = (string) ($config->secret_key ?: config('services.korapay.secret_key', ''));

        $response = Http::withToken($secretKey)
            ->acceptJson()
            ->post('https://api.korapay.com/merchant/api/v1/charges/initialize', [
                'reference' => $transaction->reference,
                'amount' => (float) $transaction->amount,
                'currency' => $transaction->currency,
                'redirect_url' => $transaction->callback_url,
                'customer' => [
                    'email' => $transaction->customer_email,
                    'name' => $transaction->customer_name,
                ],
                'metadata' => [
                    'invoice_id' => $transaction->invoice_id,
                    'student_id' => $transaction->student_id,
                    'branch_id' => $transaction->branch_id,
                ],
            ]);

        $payload = $response->json() ?? [];

        if (! $response->successful() || empty($payload['data']['checkout_url'])) {
            throw ValidationException::withMessages([
                'provider' => [$payload['message'] ?? 'Unable to initialize payment with Korapay.'],
            ]);
        }

        return [
            'checkout_url' => (string) $payload['data']['checkout_url'],
            'provider_reference' => $payload['data']['reference'] ?? $transaction->reference,
            'raw_response' => $payload,
        ];
    }

    public function verifyPayment(string $reference, PaymentGatewayConfig $config): array
    {
        $secretKey = (string) ($config->secret_key ?: config('services.korapay.secret_key', ''));

        $response = Http::withToken($secretKey)
            ->acceptJson()
            ->get("https://api.korapay.com/merchant/api/v1/charges/{$reference}");

        $payload = $response->json() ?? [];

        if (! $response->successful() || empty($payload['data'])) {
            throw ValidationException::withMessages([
                'reference' => [$payload['message'] ?? 'Unable to verify payment with Korapay.'],
            ]);
        }

        $gatewayStatus = strtolower((string) ($payload['data']['status'] ?? 'pending'));
        $normalizedStatus = match ($gatewayStatus) {
            'success', 'successful' => 'successful',
            'failed', 'expired' => 'failed',
            default => 'pending',
        };

        $amount = round((float) ($payload['data']['amount'] ?? 0), 2);

        return [
            'status' => $normalizedStatus,
            'amount' => $amount,
            'provider_reference' => $payload['data']['payment_reference'] ?? ($payload['data']['reference'] ?? $reference),
            'raw_response' => $payload,
        ];
    }

    public function verifyWebhookSignature(Request $request, PaymentGatewayConfig $config): bool
    {
        $signature = (string) $request->header('x-korapay-signature', '');
        $secret = (string) ($config->webhook_secret ?: $config->secret_key ?: '');

        if ($signature === '' || $secret === '') {
            return false;
        }

        $dataPayload = $request->input('data', []);
        $encodedData = is_array($dataPayload)
            ? (json_encode($dataPayload, JSON_UNESCAPED_SLASHES) ?: '')
            : (string) $request->getContent();

        $computed = hash_hmac('sha256', $encodedData, $secret);

        return hash_equals($computed, $signature)
            || hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature);
    }
}
