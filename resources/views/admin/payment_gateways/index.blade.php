@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Online Payment Gateways (Paystack, Flutterwave & Korapay)</h4>
            <p class="text-muted mb-0">Configure API keys, test/live environment modes, and set the active default provider per campus</p>
        </div>
        <span class="badge bg-primary-subtle text-primary px-3 py-2">
            <i class="ti ti-building-community me-1"></i>Configuring Campus: <strong>{{ $selectedBranch?->name ?? 'All Campuses' }}</strong>
        </span>
    </div>

    <div class="alert alert-info d-flex align-items-center mb-4 border-0 shadow-sm">
        <i class="ti ti-info-circle fs-5 me-2"></i>
        <div>
            Enable one or more payment gateways below (<strong>Paystack</strong>, <strong>Flutterwave</strong>, or <strong>Korapay</strong>) and mark your preferred provider as the <strong>Default Active Provider</strong> for online student enrollment and invoice checkout.
        </div>
    </div>

    <!-- 3 Gateway Configuration Cards -->
    <div class="row g-3 mb-4">
        @php
            $providers = [
                'paystack' => [
                    'name' => 'Paystack',
                    'badge' => 'bg-info',
                    'desc' => 'Accept Card, Bank Transfer, USSD & Pay with Bank in NGN via Paystack.',
                ],
                'flutterwave' => [
                    'name' => 'Flutterwave',
                    'badge' => 'bg-warning text-dark',
                    'desc' => 'Accept Cards, Bank Transfers, Mobile Money & USSD via Flutterwave v3.',
                ],
                'korapay' => [
                    'name' => 'Korapay',
                    'badge' => 'bg-primary',
                    'desc' => 'Accept Pay with Bank, Virtual Accounts & Cards via Korapay Checkout.',
                ],
            ];
        @endphp

        @foreach($providers as $providerKey => $meta)
            @php
                /** @var \App\Models\PaymentGatewayConfig|null $config */
                $config = $configs->get($providerKey);
            @endphp
            <div class="col-xl-4">
                <div class="card h-100 shadow-sm {{ $config?->is_default ? 'border-primary' : 'border-0' }}">
                    <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge {{ $meta['badge'] }}">{{ $meta['name'] }}</span>
                            @if($config?->is_default)
                                <span class="badge bg-success"><i class="ti ti-check me-1"></i>Default Provider</span>
                            @endif
                        </div>
                        <span class="badge {{ $config?->is_enabled ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                            {{ $config?->is_enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">{{ $meta['desc'] }}</p>

                        <form action="{{ route('admin.payment-gateways.update') }}" method="POST">
                            @csrf
                            <input type="hidden" name="provider" value="{{ $providerKey }}">

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Campus / Branch</label>
                                <select name="branch_id" class="form-select form-select-sm" required>
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}" {{ $selectedBranch?->id === $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }} ({{ strtoupper($branch->code) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Environment Mode</label>
                                <select name="mode" class="form-select form-select-sm" required>
                                    <option value="test" {{ ($config?->mode ?? 'test') === 'test' ? 'selected' : '' }}>Test / Sandbox Mode</option>
                                    <option value="live" {{ ($config?->mode ?? 'test') === 'live' ? 'selected' : '' }}>Live Production Mode</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Public Key</label>
                                <input type="text" name="public_key" class="form-control form-control-sm"
                                    placeholder="{{ $config?->public_key ? '•••••••• (Saved — enter new to replace)' : 'pk_test_...' }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Secret Key</label>
                                <input type="password" name="secret_key" class="form-control form-control-sm"
                                    placeholder="{{ $config?->secret_key ? '•••••••• (Encrypted — enter new to replace)' : 'sk_test_...' }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Webhook Secret / Hash</label>
                                <input type="password" name="webhook_secret" class="form-control form-control-sm"
                                    placeholder="{{ $config?->webhook_secret ? '•••••••• (Saved)' : 'Optional webhook signature secret' }}">
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-3 pt-2 border-top">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_enabled" value="1"
                                        id="enable_{{ $providerKey }}" {{ $config?->is_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold small" for="enable_{{ $providerKey }}">Enable {{ $meta['name'] }}</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_default" value="1"
                                        id="default_{{ $providerKey }}" {{ $config?->is_default ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold small text-primary" for="default_{{ $providerKey }}">Set as Default</label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="ti ti-device-floppy me-1"></i>Save {{ $meta['name'] }} Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Recent Online Transactions -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
            <h5 class="mb-0 fw-semibold">Recent Online Payment Transactions</h5>
            <span class="badge bg-primary-subtle text-primary">{{ $recentTransactions->count() }} transactions</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Reference</th>
                            <th>Provider</th>
                            <th>Purpose</th>
                            <th>Payer / Student</th>
                            <th>Amount</th>
                            <th>Channel</th>
                            <th>Status</th>
                            <th class="pe-4">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $tx)
                            <tr>
                                <td class="ps-4"><code>{{ $tx->reference }}</code></td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase">
                                        {{ $tx->provider instanceof \BackedEnum ? $tx->provider->value : $tx->provider }}
                                    </span>
                                </td>
                                <td>
                                    @if($tx->enrollment_application_id)
                                        <span class="badge bg-info-subtle text-info">Enrollment Fee ({{ $tx->enrollmentApplication?->reference_no }})</span>
                                    @elseif($tx->invoice_id)
                                        <span class="badge bg-primary-subtle text-primary">Invoice ({{ $tx->invoice?->invoice_number }})</span>
                                    @else
                                        <span class="text-muted">Online Payment</span>
                                    @endif
                                </td>
                                <td>
                                    @if($tx->student)
                                        {{ $tx->student->surname }} {{ $tx->student->first_name }}
                                    @elseif($tx->enrollmentApplication)
                                        {{ $tx->enrollmentApplication->surname }} {{ $tx->enrollmentApplication->first_name }}
                                    @else
                                        {{ $tx->payer_email }}
                                    @endif
                                </td>
                                <td class="fw-bold text-nowrap">{{ $tx->currency }} {{ number_format((float) $tx->amount, 2) }}</td>
                                <td>{{ $tx->channel ?? '—' }}</td>
                                <td>
                                    @php
                                        $badge = match($tx->status) {
                                            'successful' => 'bg-success-subtle text-success',
                                            'failed' => 'bg-danger-subtle text-danger',
                                            'expired' => 'bg-secondary-subtle text-secondary',
                                            default => 'bg-warning-subtle text-warning',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }} text-uppercase">{{ $tx->status }}</span>
                                </td>
                                <td class="small text-muted text-nowrap pe-4">{{ $tx->created_at?->format('d M Y, H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No online payment transactions recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
