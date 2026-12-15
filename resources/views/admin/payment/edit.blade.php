@extends('layouts.master')

@section('content')
<div class="container-fluid py-3">
    <!-- Header with Back Button -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0 text-dark">Update Payment method</h3>
        <a href="{{ route('admin.payment-methods.index') }}" class="btn btn-primary px-3 fw-semibold">
            <i class="ti ti-arrow-left me-1"></i> back
        </a>
    </div>

    <!-- Error / Success Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2 fs-5"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-triangle me-2 fs-5"></i>
            <strong>Please fix the errors below:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Form Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.payment-methods.update', $method->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Name Field -->
                <div class="mb-4">
                    <label for="name" class="form-label fw-semibold text-secondary">Name</label>
                    <input type="text" id="name" name="name" class="form-control form-control-lg border-2 @error('name') is-invalid @enderror"
                           value="{{ old('name', $method->name) }}" required>
                </div>

                <!-- Minimum & Maximum Amount -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="min_amount" class="form-label fw-semibold text-secondary">Minimum Amount</label>
                        <input type="number" step="any" id="min_amount" name="min_amount" class="form-control form-control-lg border-2 @error('min_amount') is-invalid @enderror"
                               value="{{ old('min_amount', $method->min_amount) }}">
                        <div class="form-text text-muted mt-1">Required but only applies to withdrawal</div>
                    </div>
                    <div class="col-md-6">
                        <label for="max_amount" class="form-label fw-semibold text-secondary">Maximum Amount</label>
                        <input type="number" step="any" id="max_amount" name="max_amount" class="form-control form-control-lg border-2 @error('max_amount') is-invalid @enderror"
                               value="{{ old('max_amount', $method->max_amount) }}">
                        <div class="form-text text-muted mt-1">Required but only applies to withdrawal</div>
                    </div>
                </div>

                <!-- Charges & Charges Type -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="charges" class="form-label fw-semibold text-secondary">Charges</label>
                        <input type="number" step="any" id="charges" name="charges" class="form-control form-control-lg border-2 @error('charges') is-invalid @enderror"
                               value="{{ old('charges', $method->charges ?? 0) }}">
                        <div class="form-text text-muted mt-1">Required but only applies to withdrawal</div>
                    </div>
                    <div class="col-md-6">
                        <label for="charges_type" class="form-label fw-semibold text-secondary">Charges Type</label>
                        <select id="charges_type" name="charges_type" class="form-select form-select-lg border-2 @error('charges_type') is-invalid @enderror">
                            <option value="percentage" {{ old('charges_type', $method->charges_type) === 'percentage' ? 'selected' : '' }}>percentage</option>
                            <option value="fixed" {{ old('charges_type', $method->charges_type) === 'fixed' ? 'selected' : '' }}>fixed</option>
                        </select>
                        <div class="form-text text-muted mt-1">Required but only applies to withdrawal</div>
                    </div>
                </div>

                <!-- Type & Image url -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="type" class="form-label fw-semibold text-secondary">Type</label>
                        <select id="type" name="type" class="form-select form-select-lg border-2 @error('type') is-invalid @enderror" onchange="toggleTypeFields(this.value)">
                            <option value="crypto" {{ old('type', $method->type) === 'crypto' ? 'selected' : '' }}>crypto</option>
                            <option value="currency" {{ old('type', $method->type) === 'currency' ? 'selected' : '' }}>currency</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="image_url" class="form-label fw-semibold text-secondary">Image url</label>
                        <input type="text" id="image_url" name="image_url" class="form-control form-control-lg border-2 @error('image_url') is-invalid @enderror"
                               value="{{ old('image_url', $method->image_url) }}">
                    </div>
                </div>

                <!-- Currency Fields (Bank Transfer / Gift Card Details) -->
                <div id="currency_fields" style="{{ old('type', $method->type) === 'currency' ? '' : 'display: none;' }}">
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="bank_name" class="form-label fw-semibold text-secondary">Bank Name</label>
                            <input type="text" id="bank_name" name="bank_name" class="form-control form-control-lg border-2"
                                   value="{{ old('bank_name', $method->bank_name) }}">
                        </div>
                        <div class="col-md-6">
                            <label for="account_name" class="form-label fw-semibold text-secondary">Account Name</label>
                            <input type="text" id="account_name" name="account_name" class="form-control form-control-lg border-2"
                                   value="{{ old('account_name', $method->account_name) }}">
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="account_number" class="form-label fw-semibold text-secondary">Account Number</label>
                            <input type="text" id="account_number" name="account_number" class="form-control form-control-lg border-2"
                                   value="{{ old('account_number', $method->account_number) }}">
                        </div>
                        <div class="col-md-6">
                            <label for="swift_code" class="form-label fw-semibold text-secondary">Swift/Other Code</label>
                            <input type="text" id="swift_code" name="swift_code" class="form-control form-control-lg border-2"
                                   value="{{ old('swift_code', $method->swift_code) }}">
                        </div>
                    </div>
                </div>

                <!-- Crypto Fields (Wallet Address & Barcode) -->
                <div id="crypto_fields" style="{{ old('type', $method->type) === 'crypto' ? '' : 'display: none;' }}">
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="wallet_address" class="form-label fw-semibold text-secondary">Wallet Address</label>
                            <input type="text" id="wallet_address" name="wallet_address" class="form-control form-control-lg border-2 font-monospace"
                                   value="{{ old('wallet_address', $method->wallet_address) }}">
                        </div>
                        <div class="col-md-6">
                            <label for="barcode" class="form-label fw-semibold text-secondary">Barcode</label>
                            <input type="file" id="barcode" name="barcode" class="form-control form-control-lg border-2" accept="image/*">
                            @if($method->barcode)
                                <div class="mt-2">
                                    <small class="text-muted">Current barcode:</small>
                                    <a href="{{ asset('storage/' . $method->barcode) }}" target="_blank" class="ms-1 text-primary">View file</a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="network_type" class="form-label fw-semibold text-secondary">Wallet Address Network Type</label>
                            <input type="text" id="network_type" name="network_type" class="form-control form-control-lg border-2"
                                   value="{{ old('network_type', $method->network_type) }}" placeholder="e.g. Bitcoin, ERC20, TRC20, BEP20">
                        </div>
                    </div>
                </div>

                <!-- Status & Type For (Key Feature: Enable / Disable) -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold text-secondary">Status</label>
                        <select id="status" name="status" class="form-select form-select-lg border-2 fw-semibold @error('status') is-invalid @enderror">
                            <option value="enabled" {{ old('status', $method->status) === 'enabled' ? 'selected' : '' }}>enabled</option>
                            <option value="disabled" {{ old('status', $method->status) === 'disabled' ? 'selected' : '' }}>disabled</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="type_for" class="form-label fw-semibold text-secondary">Type for</label>
                        <select id="type_for" name="type_for" class="form-select form-select-lg border-2 @error('type_for') is-invalid @enderror">
                            <option value="both" {{ old('type_for', $method->type_for) === 'both' ? 'selected' : '' }}>both</option>
                            <option value="deposit" {{ old('type_for', $method->type_for) === 'deposit' ? 'selected' : '' }}>deposit</option>
                            <option value="withdrawal" {{ old('type_for', $method->type_for) === 'withdrawal' ? 'selected' : '' }}>withdrawal</option>
                        </select>
                    </div>
                </div>

                <!-- Optional Note -->
                <div class="mb-4">
                    <label for="optional_note" class="form-label fw-semibold text-secondary">Optional Note</label>
                    <input type="text" id="optional_note" name="optional_note" class="form-control form-control-lg border-2"
                           value="{{ old('optional_note', $method->optional_note) }}" placeholder="e.g. Payment may take up to 24 hours or Instant">
                </div>

                <!-- Submit Button -->
                <div class="pt-3">
                    <button type="submit" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleTypeFields(val) {
        const cryptoFields = document.getElementById('crypto_fields');
        const currencyFields = document.getElementById('currency_fields');
        if (val === 'crypto') {
            cryptoFields.style.display = 'block';
            currencyFields.style.display = 'none';
        } else {
            cryptoFields.style.display = 'none';
            currencyFields.style.display = 'block';
        }
    }
</script>
@endpush
@endsection
