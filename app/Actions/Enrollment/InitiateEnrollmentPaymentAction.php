<?php

namespace App\Actions\Enrollment;

use App\Models\Branch;
use App\Models\EnrollmentApplication;
use App\Models\PaymentTransaction;
use App\Services\AuditLogService;
use App\Services\PaymentGateway\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InitiateEnrollmentPaymentAction
{
    public function __construct(
        protected PaymentGatewayManager $gatewayManager,
    ) {}

    /**
     * @param  array{
     *     provider?: string|null,
     *     callback_url?: string|null,
     *     reactivate?: bool
     * }  $data
     */
    public function execute(EnrollmentApplication $enrollment, array $data = []): PaymentTransaction
    {
        return DB::transaction(function () use ($enrollment, $data): PaymentTransaction {
            $enrollment = EnrollmentApplication::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($enrollment->id);

            if ($enrollment->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'payment_status' => ['Payment for this enrollment application has already been completed.'],
                ]);
            }

            $isExpired = $enrollment->expires_at !== null && $enrollment->expires_at->isPast();
            if ($isExpired) {
                if (! empty($data['reactivate'])) {
                    $enrollment->update([
                        'expires_at' => now()->addHours(24),
                        'payment_status' => 'unpaid',
                    ]);
                } else {
                    $enrollment->update(['payment_status' => 'expired']);

                    throw ValidationException::withMessages([
                        'payment_status' => ['This enrollment reservation has expired. Set reactivate=true to extend your slot and proceed to payment.'],
                    ]);
                }
            }

            $config = $this->gatewayManager->resolveConfigForBranch(
                $enrollment->branch_id,
                $data['provider'] ?? null,
            );

            $branch = Branch::query()->findOrFail($enrollment->branch_id);
            $amount = round((float) ($enrollment->enrollment_fee_amount ?: 15000.00), 2);
            $reference = strtoupper($branch->code).'-ENR-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6));

            $transaction = PaymentTransaction::query()->create([
                'branch_id' => $enrollment->branch_id,
                'enrollment_application_id' => $enrollment->id,
                'provider' => $config->provider,
                'reference' => $reference,
                'amount' => $amount,
                'currency' => 'NGN',
                'status' => 'pending',
                'customer_email' => $enrollment->parent_email,
                'customer_name' => $enrollment->parent_name ?: trim($enrollment->first_name.' '.$enrollment->surname),
                'callback_url' => $data['callback_url'] ?? config('app.url').'/enroll/payment/callback',
            ]);

            $driver = $this->gatewayManager->driver($config->provider);
            $initialized = $driver->initializePayment($transaction, $config);

            $transaction->update([
                'checkout_url' => $initialized['checkout_url'],
                'provider_reference' => $initialized['provider_reference'],
                'raw_response' => $initialized['raw_response'],
            ]);

            $enrollment->update([
                'payment_status' => 'pending',
            ]);

            AuditLogService::record(
                action: 'enrollment.payment_initiated',
                auditable: $enrollment,
                newValues: [
                    'application_number' => $enrollment->application_number,
                    'reference' => $transaction->reference,
                    'provider' => $config->provider->value,
                    'amount' => $amount,
                ],
                branchId: $enrollment->branch_id,
            );

            return $transaction->load('enrollmentApplication');
        });
    }
}
