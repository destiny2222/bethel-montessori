@extends('layouts.master')

@section('content')
<div class="container-fluid py-2">

    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1" style="color: #4a4a58; font-size: 1.65rem;">
                Edit User: {{ $userToEdit->name }}
            </h3>
            <span class="text-muted fs-3">Update client profile and financial balances</span>
        </div>
        <div>
            <a href="{{ route('admin.users.show', $userToEdit->id) }}" class="btn btn-outline-secondary px-3 py-2 fw-medium rounded-pill">
                <i class="ti ti-arrow-left me-1"></i> Back to User
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-triangle me-2"></i><strong>Please fix the errors below:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm" style="border-radius: 6px; background: #ffffff;">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.users.update', $userToEdit->id) }}" method="POST">
                @csrf
                @method('PUT')

                <h5 class="fw-bold text-dark mb-4 pb-2 border-bottom">
                    <i class="ti ti-user me-2 text-primary"></i>Personal Information
                </h5>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $userToEdit->name) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Username</label>
                        <input type="text" name="username" class="form-control @error('username') is-invalid @enderror"
                               value="{{ old('username', $userToEdit->username) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $userToEdit->email) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Mobile Number</label>
                        <input type="text" name="phone_number" class="form-control @error('phone_number') is-invalid @enderror"
                               value="{{ old('phone_number', $userToEdit->phone_number ?? $userToEdit->phone) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Nationality / Country</label>
                        <input type="text" name="country" class="form-control @error('country') is-invalid @enderror"
                               value="{{ old('country', $userToEdit->country) }}" placeholder="e.g. Angola, United States">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Date of Birth</label>
                        <input type="date" name="dob" class="form-control @error('dob') is-invalid @enderror"
                               value="{{ old('dob', $userToEdit->dob ? \Carbon\Carbon::parse($userToEdit->dob)->format('Y-m-d') : '') }}">
                    </div>
                </div>

                <h5 class="fw-bold text-dark mb-4 pb-2 border-bottom">
                    <i class="ti ti-wallet me-2 text-success"></i>Financial Balances & Trading
                </h5>

                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Account Balance ($)</label>
                        <input type="number" step="any" name="available_balance" class="form-control @error('available_balance') is-invalid @enderror"
                               value="{{ old('available_balance', $userToEdit->available_balance) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Profit ($)</label>
                        <input type="number" step="any" name="profit" class="form-control @error('profit') is-invalid @enderror"
                               value="{{ old('profit', $userToEdit->profit) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Referral Bonus ($)</label>
                        <input type="number" step="any" name="referral_bonus" class="form-control @error('referral_bonus') is-invalid @enderror"
                               value="{{ old('referral_bonus', $userToEdit->referral_bonus) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Bonus ($)</label>
                        <input type="number" step="any" name="bonus_balance" class="form-control @error('bonus_balance') is-invalid @enderror"
                               value="{{ old('bonus_balance', $userToEdit->bonus_balance) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Withdrawal Code</label>
                        <input type="text" name="withdrawal_code" class="form-control font-monospace @error('withdrawal_code') is-invalid @enderror"
                               value="{{ old('withdrawal_code', $userToEdit->withdrawal_code) }}">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Min Trades to Withdraw</label>
                        <input type="number" min="0" step="1" name="min_trades_for_withdrawal" class="form-control @error('min_trades_for_withdrawal') is-invalid @enderror"
                               value="{{ old('min_trades_for_withdrawal', $userToEdit->min_trades_for_withdrawal ?? 6) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Trade Mode</label>
                        <select name="trade_mode" class="form-select @error('trade_mode') is-invalid @enderror">
                            <option value="on" {{ old('trade_mode', strtolower($userToEdit->trade_mode ?? 'on')) === 'on' ? 'selected' : '' }}>On</option>
                            <option value="off" {{ old('trade_mode', strtolower($userToEdit->trade_mode ?? 'on')) === 'off' ? 'selected' : '' }}>Off</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">Account Status</label>
                        <select name="is_banned" class="form-select @error('is_banned') is-invalid @enderror">
                            <option value="0" {{ !old('is_banned', $userToEdit->is_banned) ? 'selected' : '' }}>Active</option>
                            <option value="1" {{ old('is_banned', $userToEdit->is_banned) ? 'selected' : '' }}>Banned</option>
                        </select>
                    </div>
                </div>

                <h5 class="fw-bold text-dark mb-4 pb-2 border-bottom">
                    <i class="ti ti-lock me-2 text-warning"></i>Security
                </h5>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13.5px;">New Password (leave empty to keep current)</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="••••••••">
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3 pt-3">
                    <button type="submit" class="btn btn-primary px-4 py-2 fw-medium"
                            style="background-color: #2563eb; border-color: #2563eb; border-radius: 4px;">
                        Save Changes
                    </button>
                    <a href="{{ route('admin.users.show', $userToEdit->id) }}" class="btn btn-outline-secondary px-4 py-2"
                       style="border-radius: 4px;">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
