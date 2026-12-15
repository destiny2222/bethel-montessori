<?php

namespace App\Actions\Fee;

use App\Models\Branch;
use App\Models\FeeDiscount;
use App\Models\FeeMaster;
use App\Models\Invoice;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

class GenerateStudentInvoiceAction
{
    /**
     * @param  array{
     *     branch_id: string,
     *     academic_session_id: string,
     *     student_id: string,
     *     fee_master_id?: string|null,
     *     fee_discount_id?: string|null,
     *     title?: string|null,
     *     subtotal_amount?: float|int|string|null,
     *     fine_amount?: float|int|string|null,
     *     due_date?: string|null
     * }  $data
     */
    public function execute(array $data, Authenticatable $creator): Invoice
    {
        return DB::transaction(function () use ($data, $creator): Invoice {
            $branch = Branch::query()->findOrFail($data['branch_id']);
            $feeMaster = ! empty($data['fee_master_id'])
                ? FeeMaster::withoutGlobalScopes()->with('feeType')->findOrFail($data['fee_master_id'])
                : null;

            $subtotal = isset($data['subtotal_amount'])
                ? (float) $data['subtotal_amount']
                : ($feeMaster ? (float) $feeMaster->amount : 0.0);

            $fineAmount = isset($data['fine_amount'])
                ? (float) $data['fine_amount']
                : ($feeMaster ? (float) $feeMaster->fine_amount : 0.0);

            $discountAmount = 0.0;
            if (! empty($data['fee_discount_id'])) {
                $discount = FeeDiscount::withoutGlobalScopes()->findOrFail($data['fee_discount_id']);
                if ($discount->discount_type === 'percentage') {
                    $discountAmount = round($subtotal * ((float) $discount->value / 100), 2);
                } else {
                    $discountAmount = min($subtotal, (float) $discount->value);
                }
            }

            $totalAmount = max(0.0, round(($subtotal - $discountAmount) + $fineAmount, 2));

            $title = $data['title']
                ?? ($feeMaster?->feeType?->name ?? 'Tuition & School Fee Invoice');

            $dueDate = $data['due_date'] ?? $feeMaster?->due_date?->toDateString();

            return Invoice::query()->create([
                'branch_id' => $branch->id,
                'academic_session_id' => $data['academic_session_id'],
                'student_id' => $data['student_id'],
                'fee_master_id' => $feeMaster?->id,
                'fee_discount_id' => $data['fee_discount_id'] ?? null,
                'invoice_number' => $this->generateInvoiceNumber($branch),
                'title' => $title,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discountAmount,
                'fine_amount' => $fineAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'balance_amount' => $totalAmount,
                'due_date' => $dueDate,
                'status' => $totalAmount <= 0 ? 'paid' : 'unpaid',
                'created_by' => (string) $creator->getAuthIdentifier(),
            ]);
        });
    }

    protected function generateInvoiceNumber(Branch $branch): string
    {
        $year = now()->format('Y');
        $prefix = strtoupper($branch->code).'/INV/'.$year.'/';

        $count = Invoice::withoutGlobalScopes()
            ->withTrashed()
            ->where('branch_id', $branch->id)
            ->where('invoice_number', 'like', $prefix.'%')
            ->count();

        return $prefix.str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);
    }
}
