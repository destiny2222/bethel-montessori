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
    /**
     * Initialize an online payment for an invoice.
     */
    public function initialize(InitializeOnlinePaymentRequest $request, InitializeOnlinePaymentAction $action): JsonResponse
    {
        $invoice = Invoice::query()->findOrFail($request->string('invoice_id'));

        $policy = app(PaymentTransactionPolicy::class);
        if (! $request->user()->hasRole('super_admin') && ! $policy->initiateForInvoice($request->user(), $invoice)) {
            return $this->errorResponse('You are not authorized to initiate payment for this invoice.', 403);
        }

        $transaction = $action->execute($request->validated(), $request->user());

        return $this->successResponse(
            new PaymentTransactionResource($transaction),
            'Payment initialized successfully.',
            201,
        );
    }

    /**
     * Verify an online payment transaction by its reference.
     */
    public function verify(string $reference, Request $request, VerifyOnlinePaymentAction $action): JsonResponse
    {
        $transaction = PaymentTransaction::query()
            ->where('reference', $reference)
            ->firstOrFail();

        Gate::authorize('view', $transaction);

        $verified = $action->execute($reference, $request->user());

        return $this->successResponse(
            new PaymentTransactionResource($verified),
            'Payment verified successfully.',
        );
    }

    /**
     * Handle an incoming payment provider webhook.
     */
    public function webhook(
        string $provider,
        Request $request,
        PaymentGatewayManager $gatewayManager,
        VerifyOnlinePaymentAction $verifyAction,
    ): JsonResponse {
        $providerEnum = PaymentProvider::tryFrom(strtolower($provider));

        if (! $providerEnum) {
            return $this->errorResponse('Unsupported payment provider.', 400);
        }

        $reference = match ($providerEnum) {
            PaymentProvider::Paystack => (string) $request->input('data.reference', ''),
            PaymentProvider::Flutterwave => (string) ($request->input('data.tx_ref') ?: $request->input('txRef', '')),
            PaymentProvider::Korapay => (string) $request->input('data.reference', ''),
        };

        if ($reference === '') {
            return $this->errorResponse('Missing transaction reference.', 400);
        }

        $transaction = PaymentTransaction::query()
            ->where('reference', $reference)
            ->first();

        if (! $transaction) {
            return $this->errorResponse('Transaction not found.', 404);
        }

        $config = PaymentGatewayConfig::query()
            ->where('branch_id', $transaction->branch_id)
            ->where('provider', $providerEnum->value)
            ->first();

        if (! $config) {
            return $this->errorResponse('Gateway configuration not found.', 400);
        }

        $driver = $gatewayManager->driver($providerEnum);
        if (! $driver->verifyWebhookSignature($request, $config)) {
            return $this->errorResponse('Invalid webhook signature.', 401);
        }

        $verifyAction->execute($reference);

        return $this->successResponse(['status' => 'ok'], 'Webhook processed successfully.');
    }
}
