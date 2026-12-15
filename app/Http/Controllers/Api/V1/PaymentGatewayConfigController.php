<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fee\ConfigurePaymentGatewayAction;
use App\Enums\PaymentProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\ConfigurePaymentGatewayRequest;
use App\Http\Resources\PaymentGatewayConfigResource;
use App\Models\PaymentGatewayConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PaymentGatewayConfigController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PaymentGatewayConfig::class);

        $configs = PaymentGatewayConfig::query()->orderByDesc('is_default')->get();

        return PaymentGatewayConfigResource::collection($configs);
    }

    public function active(Request $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        $enabled = PaymentGatewayConfig::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('is_enabled', true)
            ->orderByDesc('is_default')
            ->get();

        $defaultConfig = $enabled->firstWhere('is_default', true) ?? $enabled->first();

        return response()->json([
            'data' => [
                'supported_providers' => array_map(fn (PaymentProvider $p) => $p->value, PaymentProvider::cases()),
                'default_provider' => $defaultConfig?->provider?->value,
                'enabled_providers' => $enabled->map(fn (PaymentGatewayConfig $c) => [
                    'provider' => $c->provider instanceof PaymentProvider ? $c->provider->value : (string) $c->provider,
                    'is_default' => $c->is_default,
                    'mode' => $c->mode,
                    'public_key' => $c->public_key,
                ])->values(),
            ],
        ]);
    }

    public function upsert(ConfigurePaymentGatewayRequest $request, ConfigurePaymentGatewayAction $action): JsonResponse
    {
        $branchId = (string) ($request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id));

        Gate::authorize('update', [PaymentGatewayConfig::class, $branchId]);

        $config = $action->execute([
            ...$request->validated(),
            'branch_id' => $branchId,
        ], $request->user());

        return (new PaymentGatewayConfigResource($config))
            ->response()
            ->setStatusCode(200);
    }
}
