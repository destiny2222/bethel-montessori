@extends('layouts.master')

@section('content')
<div class="container-fluid py-3">
    <!-- Page Title -->
    <h3 class="fw-bold mb-4 text-dark">Payment Settings</h3>

    <!-- Flash Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2 fs-5"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-triangle me-2 fs-5"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Sub-tab Navigation (Matching Screenshot) -->
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.payment-methods.index') }}" class="btn btn-primary px-4 py-2 fw-semibold">Payment Methods</a>
        <button type="button" class="btn btn-outline-secondary px-4 py-2 bg-white text-dark border fw-medium" onclick="alert('Payment preference settings coming soon.')">Payment Preference</button>
        <button type="button" class="btn btn-outline-secondary px-4 py-2 bg-white text-dark border fw-medium" onclick="alert('Coinpayment gateway settings coming soon.')">Coinpayment</button>
        <button type="button" class="btn btn-outline-secondary px-4 py-2 bg-white text-dark border fw-medium" onclick="alert('Third-party payment gateways settings coming soon.')">Gateways</button>
        <button type="button" class="btn btn-outline-secondary px-4 py-2 bg-white text-dark border fw-medium" onclick="alert('Direct bank transfer settings coming soon.')">Transfer</button>
    </div>

    <!-- Main Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <!-- Card Header Section -->
            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                <h4 class="fw-bold mb-0 text-dark">Payment Methods</h4>
                <a href="{{ route('admin.payment-methods.create') }}" class="btn btn-primary px-3 fw-semibold">
                    <i class="ti ti-plus me-1"></i> Add New
                </a>
            </div>

            <!-- Methods Table -->
            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="text-secondary small fw-bold border-bottom">
                        <tr>
                            <th scope="col" class="py-3 ps-3">Method Name</th>
                            <th scope="col" class="py-3">Type</th>
                            <th scope="col" class="py-3">Used for</th>
                            <th scope="col" class="py-3 text-center">Status</th>
                            <th scope="col" class="py-3 text-end pe-3">Option</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($methods as $method)
                            <tr>
                                <!-- Method Name -->
                                <td class="ps-3 py-3">
                                    <div class="d-flex align-items-center">
                                        @if($method->type === 'crypto')
                                            <span class="badge bg-light text-primary me-2 rounded-circle p-2">
                                                <i class="ti ti-currency-bitcoin fs-5"></i>
                                            </span>
                                        @else
                                            <span class="badge bg-light text-success me-2 rounded-circle p-2">
                                                <i class="ti ti-credit-card fs-5"></i>
                                            </span>
                                        @endif
                                        <span class="fw-bold text-dark fs-4">{{ $method->name }}</span>
                                    </div>
                                </td>

                                <!-- Type -->
                                <td class="py-3 text-muted text-capitalize fs-3">
                                    {{ $method->type }}
                                </td>

                                <!-- Used for -->
                                <td class="py-3 text-muted text-capitalize fs-3">
                                    {{ $method->type_for }}
                                </td>

                                <!-- Status (Toggleable directly by click) -->
                                <td class="py-3 text-center">
                                    <form action="{{ route('admin.payment-methods.toggle-status', $method->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-link p-0 text-decoration-none" title="Click to toggle status between enabled and disabled">
                                            @if($method->status === 'enabled')
                                                <span class="badge bg-success text-white px-3 py-2 rounded-pill fs-2 fw-medium shadow-sm">
                                                    enabled
                                                </span>
                                            @else
                                                <span class="badge bg-danger text-white px-3 py-2 rounded-pill fs-2 fw-medium shadow-sm" style="background-color: #ea5455 !important;">
                                                    disabled
                                                </span>
                                            @endif
                                        </button>
                                    </form>
                                </td>

                                <!-- Option Buttons -->
                                <td class="py-3 text-end pe-3">
                                    <div class="d-inline-flex gap-2 align-items-center">
                                        <!-- Edit / View Button -->
                                        <a href="{{ route('admin.payment-methods.edit', $method->id) }}" class="btn btn-primary btn-sm px-3 py-2 rounded shadow-sm" title="Edit method">
                                            <i class="ti ti-eye fs-4"></i>
                                        </a>

                                        <!-- Delete Button -->
                                        @if($method->is_default)
                                            <!-- Protected default method with tooltip -->
                                            <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top" title="you cannot delete default method">
                                                <button type="button" class="btn btn-danger btn-sm px-3 py-2 rounded opacity-50" style="background-color: #ea5455 !important; border-color: #ea5455 !important; cursor: not-allowed;" disabled>
                                                    Delete
                                                </button>
                                            </span>
                                        @else
                                            <form action="{{ route('admin.payment-methods.destroy', $method->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete {{ $method->name }}?')" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm px-3 py-2 rounded shadow-sm" style="background-color: #ea5455 !important; border-color: #ea5455 !important;">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="ti ti-mood-empty fs-9 d-block mb-2"></i>
                                    No payment methods configured yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize tooltips for default method delete button
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script>
@endpush
@endsection
