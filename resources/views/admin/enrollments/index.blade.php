@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1">Online Enrollment Applications</h4>
            <p class="text-muted mb-0">Review applications, verify online enrollment fee payments, and admit students</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.enrollments.index') }}" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Applicant name, App No, or Parent email..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending Review</option>
                        <option value="accepted" {{ request('status') === 'accepted' ? 'selected' : '' }}>Accepted / Admitted</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="payment_status" class="form-select form-select-sm">
                        <option value="">All Payment States</option>
                        <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="pending" {{ request('payment_status') === 'pending' ? 'selected' : '' }}>Pending Checkout</option>
                        <option value="failed" {{ request('payment_status') === 'failed' ? 'selected' : '' }}>Payment Failed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="program" class="form-select form-select-sm">
                        <option value="">All Programs</option>
                        <option value="nursery" {{ request('program') === 'nursery' ? 'selected' : '' }}>Nursery</option>
                        <option value="primary" {{ request('program') === 'primary' ? 'selected' : '' }}>Primary</option>
                        <option value="secondary" {{ request('program') === 'secondary' ? 'selected' : '' }}>Secondary</option>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <a href="{{ route('admin.enrollments.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Application No.</th>
                            <th>Applicant Name</th>
                            <th>Campus & Program</th>
                            <th>Parent / Guardian</th>
                            <th>Fee & Payment</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enr)
                            @php
                                $statusVal = is_object($enr->status) ? $enr->status->value : (string) $enr->status;
                                $progVal = is_object($enr->program) ? $enr->program->value : (string) $enr->program;
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <code>{{ $enr->application_number ?? 'N/A' }}</code>
                                    <div class="small text-muted">{{ $enr->created_at?->format('d M Y') }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $enr->first_name }} {{ $enr->middle_name }} {{ $enr->surname }}</div>
                                    <small class="text-muted text-capitalize">{{ $enr->gender }} · DOB: {{ $enr->dob?->format('Y-m-d') }}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $enr->branch?->name }}</div>
                                    <span class="badge bg-info-subtle text-info text-capitalize">{{ $progVal }}</span>
                                </td>
                                <td>
                                    <div>{{ $enr->parent_name }} ({{ $enr->relationship }})</div>
                                    <small class="text-muted">{{ $enr->parent_email }} · {{ $enr->parent_phone }}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold">₦{{ number_format((float) $enr->enrollment_fee_amount, 2) }}</div>
                                    @if ($enr->payment_status === 'paid')
                                        <span class="badge bg-success">Paid</span>
                                    @elseif ($enr->payment_status === 'failed')
                                        <span class="badge bg-danger">Payment Failed</span>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ ucfirst($enr->payment_status ?? 'unpaid') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($statusVal === 'accepted')
                                        <span class="badge bg-success">Accepted</span>
                                    @elseif ($statusVal === 'rejected')
                                        <span class="badge bg-danger">Rejected</span>
                                    @else
                                        <span class="badge bg-secondary">Pending Review</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    @if ($statusVal === 'pending')
                                        <div class="d-inline-flex gap-1">
                                            <form action="{{ route('admin.enrollments.review', $enr->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="action" value="accept">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="ti ti-check"></i> Accept & Admit
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#rejectModal_{{ $enr->id }}">
                                                Reject
                                            </button>
                                        </div>

                                        <!-- Reject Modal -->
                                        <div class="modal fade text-start" id="rejectModal_{{ $enr->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fw-bold">Reject Application {{ $enr->application_number }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form action="{{ route('admin.enrollments.review', $enr->id) }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="action" value="reject">
                                                        <div class="modal-body">
                                                            <label class="form-label fw-semibold">Reason for Rejection</label>
                                                            <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Provide reason..."></textarea>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger">Confirm Rejection</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <small class="text-muted">Reviewed {{ $enr->reviewed_at?->diffForHumans() }}</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No enrollment applications found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">
            {{ $enrollments->links() }}
        </div>
    </div>
</div>
@endsection
