@extends('layouts.master')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12 mb-3">
            <h3 class="fw-semibold text-dark">Wallet connect settings</h3>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-7 col-xl-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <form action="{{ route('admin.wallet-connect.update-settings') }}" method="POST">
                        @csrf

                        <!-- Min Balance -->
                        <div class="mb-3">
                            <label for="min_balance" class="form-label text-secondary fw-semibold">Min Balance</label>
                            <input type="number"
                                   step="any"
                                   name="min_balance"
                                   id="min_balance"
                                   class="form-control form-control-lg @error('min_balance') is-invalid @enderror"
                                   value="{{ old('min_balance', $settings->min_balance ?? 20000) }}"
                                   required>
                            @error('min_balance')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Return (Profit) -->
                        <div class="mb-3">
                            <label for="return_profit" class="form-label text-secondary fw-semibold">Return (Profit)</label>
                            <input type="number"
                                   step="any"
                                   name="return_profit"
                                   id="return_profit"
                                   class="form-control form-control-lg @error('return_profit') is-invalid @enderror"
                                   value="{{ old('return_profit', $settings->return_profit ?? 2000) }}"
                                   required>
                            @error('return_profit')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Turn On/Off -->
                        <div class="mb-4">
                            <label for="status" class="form-label text-secondary fw-semibold">Turn On/Off</label>
                            <select name="status" id="status" class="form-select form-select-lg @error('status') is-invalid @enderror" required>
                                <option value="1" {{ old('status', $settings->status ?? '1') == '1' ? 'selected' : '' }}>On</option>
                                <option value="0" {{ old('status', $settings->status ?? '1') == '0' ? 'selected' : '' }}>Off</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Submit Button -->
                        <div>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="ti ti-plus me-1"></i> Update Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

