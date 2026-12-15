<?php

namespace App\Actions\Fee;

use App\Enums\PaymentProvider;
use App\Models\EnrollmentApplication;
use App\Models\PaymentGatewayConfig;
use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use App\Services\AuditLogService;
use App\Services\PaymentGateway\PaymentGatewayManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

class VerifyOnlinePaymentAction
{
    public function __construct(
        protected PaymentGatewayManager $gatewayManager,
        protected RecordFeePaymentAction $recordFeePaymentAction,
    ) {}

    public function execute(string $reference, ?Authenticatable $actor = null): PaymentTransaction
    {
        return DB::transaction(function () use ($reference, $actor): PaymentTransaction {
            $transaction = PaymentTransaction::withoutGlobalScopes()
                ->lockForUpdate()
                ->where('reference', $reference)
                ->firstOrFail();

            if ($transaction->status === 'successful') {
                return $transaction->load(['enrollmentApplication', 'invoice', 'student', 'payment']);
            }

            $provider = $transaction->provider instanceof PaymentProvider
                ? $transaction->provider
                : PaymentProvider::from((string) $transaction->provider);

            $config = PaymentGatewayConfig::withoutGlobalScopes()
                ->where('branch_id', $transaction->branch_id)
                ->where('provider', $provider->value)
                ->firstOrFail();

            $driver = $this->gatewayManager->driver($provider);
            $verification = $driver->verifyPayment($transaction->reference, $config);

            if ($verification['status'] !== 'successful') {
                $transaction->update([
                    'status' => $verification['status'],
                    'provider_reference' => $verification['provider_reference'] ?? $transaction->provider_reference,
                    'raw_response' => $verification['raw_response'],
                ]);

                if ($transaction->enrollment_application_id !== null) {
                    $enrollment = EnrollmentApplication::withoutGlobalScopes()
                        ->find($transaction->enrollment_application_id);

                    if ($enrollment && $enrollment->payment_status !== 'paid') {
                        $enrollment->update([
                            'payment_status' => $verification['status'] === 'failed' ? 'failed' : 'pending',
                        ]);

                        AuditLogService::record(
                            action: 'enrollment.payment_failed',
                            auditable: $enrollment,
                            actor: $actor,
                            newValues: [
                                'reference' => $transaction->reference,
                                'provider' => $provider->value,
                                'status' => $verification['status'],
                            ],
                            branchId: $transaction->branch_id,
                        );
                    }
                }

                return $transaction->load(['enrollmentApplication', 'invoice', 'student', 'payment']);
            }

            $paidAmount = $verification['amount'] > 0
                ? $verification['amount']
                : (float) $transaction->amount;

            $paymentId = $transaction->payment_id;

            // If linked to an Invoice, settle the Invoice and create a Payment receipt
            if ($transaction->invoice_id !== null) {
                $paymentMethod = PaymentMethod::withoutGlobalScopes()->firstOrCreate(
                    [
                        'branch_id' => $transaction->branch_id,
                        'code' => $provider->paymentMethodCode(),
                    ],
                    [
                        'name' => $provider->label(),
                        'is_active' => true,
                    ],
                );

                $payment = $this->recordFeePaymentAction->execute([
                    'invoice_id' => $transaction->invoice_id,
                    'payment_method_id' => $paymentMethod->id,
                    'provider' => $provider->value,
                    'payment_transaction_id' => $transaction->id,
                    'amount' => $paidAmount,
                    'payment_date' => now()->toDateString(),
                    'reference' => $transaction->reference,
                    'note' => "Online payment via {$provider->label()}",
                ], $actor);

                $paymentId = $payment->id;
            }

            // If linked to an EnrollmentApplication, mark the enrollment as paid
            if ($transaction->enrollment_application_id !== null) {
                $enrollment = EnrollmentApplication::withoutGlobalScopes()
                    ->lockForUpdate()
                    ->find($transaction->enrollment_application_id);

                if ($enrollment) {
                    $enrollment->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    AuditLogService::record(
                        action: 'enrollment.payment_completed',
                        auditable: $enrollment,
                        actor: $actor,
                        newValues: [
                            'application_number' => $enrollment->application_number,
                            'reference' => $transaction->reference,
                            'provider' => $provider->value,
                            'amount' => $paidAmount,
                            'payment_status' => 'paid',
                        ],
                        branchId: $transaction->branch_id,
                    );
                }
            }

            $transaction->update([
                'payment_id' => $paymentId,
                'status' => 'successful',
                'provider_reference' => $verification['provider_reference'] ?? $transaction->provider_reference,
                'raw_response' => $verification['raw_response'],
                'paid_at' => now(),
            ]);

            AuditLogService::record(
                action: 'online_payment.verified',
                auditable: $transaction,
                actor: $actor,
                newValues: [
                    'provider' => $provider->value,
                    'reference' => $transaction->reference,
                    'amount' => $paidAmount,
                    'payment_id' => $paymentId,
                ],
                branchId: $transaction->branch_id,
            );

            return $transaction->load(['enrollmentApplication', 'invoice', 'student', 'payment']);
        });
    }
}
