<?php

namespace App\Actions\Fee;

use App\Models\Branch;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Services\PaymentGateway\PaymentGatewayManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InitializeOnlinePaymentAction
{
    public function __construct(
        protected PaymentGatewayManager $gatewayManager,
    ) {}

    /**
     * @param  array{
     *     invoice_id: string,
     *     provider?: string|null,
     *     amount?: float|int|string|null,
     *     customer_email?: string|null,
     *     callback_url?: string|null
     * }  $data
     */
    public function execute(array $data, Authenticatable $initiator): PaymentTransaction
    {
        return DB::transaction(function () use ($data, $initiator): PaymentTransaction {
            $invoice = Invoice::withoutGlobalScopes()
                ->with(['student.user', 'student.guardians'])
                ->findOrFail($data['invoice_id']);

            if (in_array($invoice->status, ['paid', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'invoice_id' => ["Cannot initialize online payment for a {$invoice->status} invoice."],
                ]);
            }

            $balance = round((float) $invoice->balance_amount, 2);
            $amount = isset($data['amount']) ? round((float) $data['amount'], 2) : $balance;

            if ($amount <= 0 || $amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => ["Payment amount must be between 0.01 and {$balance}."],
                ]);
            }

            $config = $this->gatewayManager->resolveConfigForBranch(
                $invoice->branch_id,
                $data['provider'] ?? null,
            );

            $branch = Branch::query()->findOrFail($invoice->branch_id);
            $student = $invoice->student;

            $customerEmail = $data['customer_email']
                ?? $student?->user?->email
                ?? $student?->guardians?->first()?->email
                ?? ($initiator->email ?? 'billing@school.test');

            $customerName = $student
                ? trim($student->first_name.' '.$student->surname)
                : ($initiator->name ?? 'Student');

            $reference = strtoupper($branch->code).'-TXN-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6));

            $transaction = PaymentTransaction::query()->create([
                'branch_id' => $invoice->branch_id,
                'invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'provider' => $config->provider,
                'reference' => $reference,
                'amount' => $amount,
                'currency' => 'NGN',
                'status' => 'pending',
                'customer_email' => $customerEmail,
                'customer_name' => $customerName,
                'callback_url' => $data['callback_url'] ?? config('app.url').'/payments/callback',
                'initiated_by' => (string) $initiator->getAuthIdentifier(),
            ]);

            $driver = $this->gatewayManager->driver($config->provider);
            $initialized = $driver->initializePayment($transaction, $config);

            $transaction->update([
                'checkout_url' => $initialized['checkout_url'],
                'provider_reference' => $initialized['provider_reference'],
                'raw_response' => $initialized['raw_response'],
            ]);

            return $transaction->load(['invoice', 'student']);
        });
    }
}
