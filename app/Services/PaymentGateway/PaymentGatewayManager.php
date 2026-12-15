<?php

namespace App\Services\PaymentGateway;

use App\Enums\PaymentProvider;
use App\Models\PaymentGatewayConfig;
use Illuminate\Validation\ValidationException;

class PaymentGatewayManager
{
    public function driver(PaymentProvider|string $provider): PaymentGatewayDriverInterface
    {
        $enum = $provider instanceof PaymentProvider
            ? $provider
            : PaymentProvider::from($provider);

        return match ($enum) {
            PaymentProvider::Paystack => app(PaystackGatewayDriver::class),
            PaymentProvider::Flutterwave => app(FlutterwaveGatewayDriver::class),
            PaymentProvider::Korapay => app(KorapayGatewayDriver::class),
        };
    }

    /**
     * Resolve the active PaymentGatewayConfig for a branch.
     * If a specific provider is requested, ensure the admin has enabled it for the branch.
     * Otherwise, return the admin's default enabled provider for the branch.
     */
    public function resolveConfigForBranch(string $branchId, PaymentProvider|string|null $requestedProvider = null): PaymentGatewayConfig
    {
        if ($requestedProvider !== null) {
            $providerValue = $requestedProvider instanceof PaymentProvider
                ? $requestedProvider->value
                : $requestedProvider;

            $config = PaymentGatewayConfig::withoutGlobalScopes()
                ->where('branch_id', $branchId)
                ->where('provider', $providerValue)
                ->where('is_enabled', true)
                ->first();

            if (! $config) {
                throw ValidationException::withMessages([
                    'provider' => ["The selected payment provider ({$providerValue}) is not enabled for this branch."],
                ]);
            }

            return $config;
        }

        $defaultConfig = PaymentGatewayConfig::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('is_enabled', true)
            ->orderByDesc('is_default')
            ->first();

        if (! $defaultConfig) {
            throw ValidationException::withMessages([
                'provider' => ['No active online payment provider has been configured for this branch.'],
            ]);
        }

        return $defaultConfig;
    }
}
