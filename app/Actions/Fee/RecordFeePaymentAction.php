<?php

namespace App\Actions\Fee;

use App\Models\Branch;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\AuditLogService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordFeePaymentAction
{
    /**
     * @param  array{
     *     invoice_id: string,
     *     payment_method_id?: string|null,
     *     bank_account_id?: string|null,
     *     amount: float|int|string,
     *     payment_date: string,
     *     reference?: string|null,
     *     note?: string|null
     * }  $data
     */
    public function execute(array $data, ?Authenticatable $collector = null): Payment
    {
        return DB::transaction(function () use ($data, $collector): Payment {
            $invoice = Invoice::withoutGlobalScopes()->lockForUpdate()->findOrFail($data['invoice_id']);

            if ($invoice->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'invoice_id' => ['Payments cannot be recorded against a cancelled invoice.'],
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            $balance = round((float) $invoice->balance_amount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment amount must be greater than zero.'],
                ]);
            }

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment amount cannot exceed the remaining invoice balance of '.number_format($balance, 2, '.', '').'.'],
                ]);
            }

            $branch = Branch::query()->findOrFail($invoice->branch_id);

            $payment = Payment::query()->create([
                'branch_id' => $invoice->branch_id,
                'invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'provider' => $data['provider'] ?? null,
                'payment_transaction_id' => $data['payment_transaction_id'] ?? null,
                'receipt_number' => $this->generateReceiptNumber($branch),
                'amount' => $amount,
                'payment_date' => $data['payment_date'],
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'collected_by' => $collector ? (string) $collector->getAuthIdentifier() : null,
            ]);

            $newPaidAmount = round((float) $invoice->paid_amount + $amount, 2);
            $newBalanceAmount = max(0.0, round((float) $invoice->total_amount - $newPaidAmount, 2));
            $newStatus = $newBalanceAmount <= 0 ? 'paid' : 'partial';

            $invoice->update([
                'paid_amount' => $newPaidAmount,
                'balance_amount' => $newBalanceAmount,
                'status' => $newStatus,
            ]);

            AuditLogService::record(
                action: 'fee.payment_collected',
                auditable: $payment,
                actor: $collector,
                newValues: [
                    'invoice_id' => $invoice->id,
                    'receipt_number' => $payment->receipt_number,
                    'amount' => $amount,
                    'invoice_status' => $newStatus,
                ],
                branchId: $invoice->branch_id,
            );

            return $payment->load(['invoice', 'student', 'paymentMethod', 'bankAccount']);
        });
    }

    protected function generateReceiptNumber(Branch $branch): string
    {
        $year = now()->format('Y');
        $prefix = strtoupper($branch->code).'/RCP/'.$year.'/';

        $count = Payment::withoutGlobalScopes()
            ->withTrashed()
            ->where('branch_id', $branch->id)
            ->where('receipt_number', 'like', $prefix.'%')
            ->count();

        return $prefix.str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);
    }
}
