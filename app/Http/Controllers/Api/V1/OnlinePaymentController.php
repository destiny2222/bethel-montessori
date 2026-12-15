<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fee\InitializeOnlinePaymentAction;
use App\Actions\Fee\VerifyOnlinePaymentAction;
use App\Enums\PaymentProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\InitializeOnlinePaymentRequest;
use App\Http\Resources\PaymentTransactionResource;
use App\Models\Invoice;
use App\Models\PaymentGatewayConfig;
use App\Models\PaymentTransaction;
use App\Policies\PaymentTransactionPolicy;
use App\Services\PaymentGateway\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OnlinePaymentController extends Controller
{
    public function initialize(InitializeOnlinePaymentRequest $request, InitializeOnlinePaymentAction $action): JsonResponse
    {
        $invoice = Invoice::withoutGlobalScopes()->findOrFail($request->string('invoice_id'));

        $policy = app(PaymentTransactionPolicy::class);
        if (! $request->user()->hasRole('super_admin') && ! $policy->initiateForInvoice($request->user(), $invoice)) {
            abort(403, 'You are not authorized to initiate payment for this invoice.');
        }

        $transaction = $action->execute($request->validated(), $request->user());

        return (new PaymentTransactionResource($transaction))
            ->response()
            ->setStatusCode(201);
    }

    public function verify(string $reference, Request $request, VerifyOnlinePaymentAction $action): PaymentTransactionResource
    {
        $transaction = PaymentTransaction::withoutGlobalScopes()
            ->where('reference', $reference)
            ->firstOrFail();

        Gate::authorize('view', $transaction);

        $verified = $action->execute($reference, $request->user());

        return new PaymentTransactionResource($verified);
    }

    public function webhook(
        string $provider,
        Request $request,
        PaymentGatewayManager $gatewayManager,
        VerifyOnlinePaymentAction $verifyAction,
    ): JsonResponse {
        $providerEnum = PaymentProvider::tryFrom(strtolower($provider));

        if (! $providerEnum) {
            return response()->json(['message' => 'Unsupported payment provider.'], 400);
        }

        $reference = match ($providerEnum) {
            PaymentProvider::Paystack => (string) $request->input('data.reference', ''),
            PaymentProvider::Flutterwave => (string) ($request->input('data.tx_ref') ?: $request->input('txRef', '')),
            PaymentProvider::Korapay => (string) $request->input('data.reference', ''),
        };

        if ($reference === '') {
            return response()->json(['message' => 'Missing transaction reference.'], 400);
        }

        $transaction = PaymentTransaction::withoutGlobalScopes()
            ->where('reference', $reference)
            ->first();

        if (! $transaction) {
            return response()->json(['message' => 'Transaction not found.'], 404);
        }

        $config = PaymentGatewayConfig::withoutGlobalScopes()
            ->where('branch_id', $transaction->branch_id)
            ->where('provider', $providerEnum->value)
            ->first();

        if (! $config) {
            return response()->json(['message' => 'Gateway configuration not found.'], 400);
        }

        $driver = $gatewayManager->driver($providerEnum);
        if (! $driver->verifyWebhookSignature($request, $config)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $verifyAction->execute($reference);

        return response()->json(['status' => 'ok']);
    }
}
