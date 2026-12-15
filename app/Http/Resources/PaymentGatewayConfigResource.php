<?php

namespace App\Http\Resources;

use App\Enums\PaymentProvider;
use App\Models\PaymentGatewayConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PaymentGatewayConfig
 */
class PaymentGatewayConfigResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $providerValue = $this->provider instanceof PaymentProvider
            ? $this->provider->value
            : (string) $this->provider;

        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'provider' => $providerValue,
            'is_enabled' => $this->is_enabled,
            'is_default' => $this->is_default,
            'mode' => $this->mode,
            'public_key' => $this->public_key,
            'has_secret_key' => ! empty($this->secret_key),
            'has_webhook_secret' => ! empty($this->webhook_secret),
            'meta' => $this->meta,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
