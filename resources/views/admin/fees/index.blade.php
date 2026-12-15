@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Fees, Invoices & Accounts</h4>
            <p class="text-muted mb-0">Generate student tuition invoices, track balances, and record fee receipts</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.payment-gateways.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="ti ti-credit-card me-1"></i> Configure Payment Gateways
            </a>
            <button class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                <i class="ti ti-cash me-1"></i> Record Manual Payment
            </button>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#generateInvoiceModal">
                <i class="ti ti-file-invoice me-1"></i> Generate Student Invoice
            </button>
        </div>
    </div>

    <div class="row g-3">
        <!-- Student Invoices -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <h5 class="mb-0 fw-semibold">Student Fee Invoices ({{ $invoices->total() }})</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Invoice #</th>
                                    <th>Student</th>
                                    <th>Title</th>
                                    <th>Total (₦)</th>
                                    <th>Paid (₦)</th>
                                    <th>Balance (₦)</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($invoices as $invoice)
                                    <tr>
                                        <td class="ps-4"><code>{{ $invoice->invoice_number }}</code></td>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $invoice->student?->surname }} {{ $invoice->student?->first_name }}</div>
                                            <small class="text-muted">{{ $invoice->student?->admission_number }}</small>
                                        </td>
                                        <td>{{ $invoice->title }}</td>
                                        <td class="fw-semibold text-nowrap">₦{{ number_format((float) $invoice->total_amount, 2) }}</td>
                                        <td class="text-success text-nowrap">₦{{ number_format((float) $invoice->paid_amount, 2) }}</td>
                                        <td class="text-danger fw-bold text-nowrap">₦{{ number_format((float) $invoice->balance_amount, 2) }}</td>
                                        <td class="text-end pe-4">
                                            @php
                                                $invStatus = $invoice->status instanceof \BackedEnum ? $invoice->status->value : (string) $invoice->status;
                                                $badge = match($invStatus) {
                                                    'paid' => 'bg-success-subtle text-success',
                                                    'partially_paid' => 'bg-info-subtle text-info',
                                                    'overdue' => 'bg-danger-subtle text-danger',
                                                    default => 'bg-warning-subtle text-warning',
                                                };
                                            @endphp
                                            <span class="badge {{ $badge }} text-uppercase">{{ str_replace('_', ' ', $invStatus) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 text-muted">No student invoices generated yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($invoices->hasPages())
                    <div class="card-footer bg-transparent">
                        {{ $invoices->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Recent Payment Receipts -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold">Recent Fee Receipts</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Receipt #</th>
                                    <th>Student</th>
                                    <th>Amount</th>
                                    <th class="pe-4">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                    <tr>
                                        <td class="ps-4"><code>{{ $payment->receipt_number }}</code></td>
                                        <td class="small">{{ $payment->student?->surname }} {{ $payment->student?->first_name }}</td>
                                        <td class="fw-bold text-success text-nowrap">₦{{ number_format((float) $payment->amount, 2) }}</td>
                                        <td class="small text-muted text-nowrap pe-4">{{ $payment->payment_date?->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No fee payments recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Student Invoice Modal -->
<div class="modal fade" id="generateInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.fees.invoices.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Generate Student Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Campus / Branch <span class="text-danger">*</span></label>
                        <select name="branch_id" class="form-select" required>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }} ({{ strtoupper($branch->code) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Academic Session <span class="text-danger">*</span></label>
                        <select name="academic_session_id" class="form-select" required>
                            @foreach($sessions as $session)
                                <option value="{{ $session->id }}">{{ $session->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                        <select name="student_id" class="form-select" required>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}">{{ $student->surname }} {{ $student->first_name }} ({{ $student->admission_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Invoice Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. First Term Tuition & Development Levy" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Amount (₦) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="subtotal_amount" class="form-control" placeholder="150000" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Due Date</label>
                            <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(14)->toDateString() }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Generate Invoice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Record Manual Payment Modal -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.fees.payments.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Record Manual Fee Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Invoice <span class="text-danger">*</span></label>
                        <select name="invoice_id" class="form-select" required>
                            @foreach($invoices as $invoice)
                                @if((float) $invoice->balance_amount > 0)
                                    <option value="{{ $invoice->id }}">
                                        {{ $invoice->invoice_number }} — {{ $invoice->student?->surname }} {{ $invoice->student?->first_name }} (Bal: ₦{{ number_format((float) $invoice->balance_amount, 2) }})
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Amount Paid (₦) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Bank / Teller Reference</label>
                        <input type="text" name="reference" class="form-control" placeholder="Optional teller or transfer reference">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Note</label>
                        <input type="text" name="note" class="form-control" placeholder="Optional payment remark">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Record & Issue Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
