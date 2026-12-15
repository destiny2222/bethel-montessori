<?php

namespace App\Actions\Fee;

use App\Enums\PaymentProvider;
use App\Models\PaymentGatewayConfig;
use App\Services\AuditLogService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

class ConfigurePaymentGatewayAction
{
    /**
     * @param  array{
     *     branch_id: string,
     *     provider: string,
     *     is_enabled: bool,
     *     is_default?: bool,
     *     mode?: string,
     *     public_key?: string|null,
     *     secret_key?: string|null,
     *     webhook_secret?: string|null,
     *     meta?: array<string, mixed>|null
     * }  $data
     */
    public function execute(array $data, Authenticatable $actor): PaymentGatewayConfig
    {
        return DB::transaction(function () use ($data, $actor): PaymentGatewayConfig {
            $branchId = $data['branch_id'];
            $provider = PaymentProvider::from($data['provider']);
            $isDefault = (bool) ($data['is_default'] ?? false);
            $isEnabled = $isDefault ? true : (bool) $data['is_enabled'];

            if ($isDefault) {
                PaymentGatewayConfig::withoutGlobalScopes()
                    ->where('branch_id', $branchId)
                    ->where('provider', '!=', $provider->value)
                    ->update(['is_default' => false]);
            }

            $existing = PaymentGatewayConfig::withoutGlobalScopes()
                ->where('branch_id', $branchId)
                ->where('provider', $provider->value)
                ->first();

            $payload = [
                'is_enabled' => $isEnabled,
                'is_default' => $isDefault,
                'mode' => $data['mode'] ?? ($existing?->mode ?? 'test'),
                'public_key' => array_key_exists('public_key', $data) ? $data['public_key'] : $existing?->public_key,
                'secret_key' => array_key_exists('secret_key', $data) ? $data['secret_key'] : $existing?->secret_key,
                'webhook_secret' => array_key_exists('webhook_secret', $data) ? $data['webhook_secret'] : $existing?->webhook_secret,
                'meta' => array_key_exists('meta', $data) ? $data['meta'] : $existing?->meta,
            ];

            $config = PaymentGatewayConfig::withoutGlobalScopes()->updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'provider' => $provider->value,
                ],
                $payload,
            );

            AuditLogService::record(
                action: 'payment_gateway.configured',
                auditable: $config,
                actor: $actor,
                oldValues: $existing ? [
                    'provider' => $provider->value,
                    'is_enabled' => $existing->is_enabled,
                    'is_default' => $existing->is_default,
                    'mode' => $existing->mode,
                ] : null,
                newValues: [
                    'provider' => $provider->value,
                    'is_enabled' => $config->is_enabled,
                    'is_default' => $config->is_default,
                    'mode' => $config->mode,
                ],
                branchId: $branchId,
            );

            return $config;
        });
    }
}
