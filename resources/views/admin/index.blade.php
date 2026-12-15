@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        <!-- Header Row -->
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
            <div>
                <h4 class="mb-1 fw-bold text-dark">Super Admin Command Center</h4>
                <p class="text-muted mb-0 fs-3">
                    Real-time academic, enrollment, and financial overview across
                    <strong>{{ session('admin_selected_branch_id') ? 'Selected Campus' : 'All Campuses' }}</strong>
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.branches.index') }}" class="btn btn-sm btn-outline-primary">
                    <i class="ti ti-building-community me-1"></i> Manage Campuses
                </a>
                <a href="{{ route('admin.enrollments.index') }}" class="btn btn-sm btn-primary">
                    <i class="ti ti-file-check me-1"></i> Review Enrollments ({{ $pending_enrollments }})
                </a>
                <a href="{{ route('admin.payment-gateways.index') }}" class="btn btn-sm btn-success">
                    <i class="ti ti-credit-card me-1"></i> Configure Payment Gateways
                </a>
            </div>
        </div>

        <!-- Primary KPI Row -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100 bg-primary-subtle">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="fw-semibold fs-3 text-primary mb-1">Active Campuses</p>
                                <h3 class="fw-bold text-primary mb-0">{{ $active_branches }} / {{ $total_branches }}</h3>
                                <small class="text-muted">Multi-branch network</small>
                            </div>
                            <span class="rounded-circle bg-primary text-white p-3 d-inline-flex">
                                <i class="ti ti-building-community fs-6"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100 bg-info-subtle">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="fw-semibold fs-3 text-info mb-1">Total Enrolled Students</p>
                                <h3 class="fw-bold text-info mb-0">{{ number_format($total_students) }}</h3>
                                <small class="text-muted">
                                    N: {{ $nursery_students }} · P: {{ $primary_students }} · S: {{ $secondary_students }}
                                </small>
                            </div>
                            <span class="rounded-circle bg-info text-white p-3 d-inline-flex">
                                <i class="ti ti-school fs-6"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100 bg-warning-subtle">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="fw-semibold fs-3 text-warning mb-1">Online Enrollments</p>
                                <h3 class="fw-bold text-warning mb-0">{{ number_format($pending_enrollments) }} Pending</h3>
                                <small class="text-muted">
                                    {{ $paid_enrollments }} Paid · {{ $accepted_enrollments }} Admitted
                                </small>
                            </div>
                            <span class="rounded-circle bg-warning text-white p-3 d-inline-flex">
                                <i class="ti ti-user-Check fs-6"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100 bg-success-subtle">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="fw-semibold fs-3 text-success mb-1">Fees Collected</p>
                                <h3 class="fw-bold text-success mb-0">₦{{ number_format($total_collected, 2) }}</h3>
                                <small class="text-muted">
                                    Outstanding: ₦{{ number_format($total_outstanding, 2) }}
                                </small>
                            </div>
                            <span class="rounded-circle bg-success text-white p-3 d-inline-flex">
                                <i class="ti ti-currency-naira fs-6"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Secondary KPI Row -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center justify-content-between py-3">
                        <div>
                            <span class="text-muted fs-2 d-block">Total Staff</span>
                            <h5 class="fw-bold mb-0">{{ number_format($total_staff) }}</h5>
                        </div>
                        <a href="{{ route('admin.staff.index') }}" class="btn btn-sm btn-light">Manage</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center justify-content-between py-3">
                        <div>
                            <span class="text-muted fs-2 d-block">Parents / Guardians</span>
                            <h5 class="fw-bold mb-0">{{ number_format($total_guardians) }}</h5>
                        </div>
                        <a href="{{ route('admin.guardians.index') }}" class="btn btn-sm btn-light">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center justify-content-between py-3">
                        <div>
                            <span class="text-muted fs-2 d-block">Portal Users</span>
                            <h5 class="fw-bold mb-0">{{ number_format($total_users) }}</h5>
                        </div>
                        <a href="{{ route('admin.user-management') }}" class="btn btn-sm btn-light">Roles</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center justify-content-between py-3">
                        <div>
                            <span class="text-muted fs-2 d-block">Enabled Payment Gateways</span>
                            <h5 class="fw-bold mb-0">
                                @if ($active_gateways->isEmpty())
                                    <span class="text-warning fs-3">Not Configured</span>
                                @else
                                    {{ $active_gateways->pluck('provider')->map(fn($p) => is_object($p) ? ucfirst($p->value) : ucfirst($p))->unique()->implode(', ') }}
                                @endif
                            </h5>
                        </div>
                        <a href="{{ route('admin.payment-gateways.index') }}" class="btn btn-sm btn-light">Setup</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Campuses Overview & Program Distribution -->
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                        <h5 class="mb-0 fw-semibold">Branches / Campuses Breakdown</h5>
                        <a href="{{ route('admin.branches.index') }}" class="btn btn-sm btn-primary">Add / Edit Branch</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4">Campus Name</th>
                                        <th>Code</th>
                                        <th>Students</th>
                                        <th>Staff</th>
                                        <th>Portal Users</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($branches_summary as $b)
                                        <tr>
                                            <td class="ps-4 fw-semibold">
                                                {{ $b->name }}
                                                @if ($b->is_main)
                                                    <span class="badge bg-primary-subtle text-primary ms-1">Main</span>
                                                @endif
                                            </td>
                                            <td><code>{{ strtoupper($b->code) }}</code></td>
                                            <td>{{ number_format($b->students_count) }}</td>
                                            <td>{{ number_format($b->staff_count) }}</td>
                                            <td>{{ number_format($b->users_count) }}</td>
                                            <td>
                                                @if ($b->is_active)
                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger">Inactive</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="mb-0 fw-semibold">Students by Program</h5>
                    </div>
                    <div class="card-body">
                        <div id="program-donut-chart" class="d-flex justify-content-center"></div>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span>Nursery</span>
                                <span class="fw-bold">{{ number_format($nursery_students) }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span>Primary</span>
                                <span class="fw-bold">{{ number_format($primary_students) }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-1">
                                <span>Secondary</span>
                                <span class="fw-bold">{{ number_format($secondary_students) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Online Enrollments & Recent Audit Logs -->
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                        <h5 class="mb-0 fw-semibold">Recent Online Enrollment Applications</h5>
                        <a href="{{ route('admin.enrollments.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4">App No.</th>
                                        <th>Applicant</th>
                                        <th>Branch / Program</th>
                                        <th>Payment</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recent_enrollments as $enr)
                                        <tr>
                                            <td class="ps-4"><code>{{ $enr->application_number ?? 'N/A' }}</code></td>
                                            <td>
                                                <div class="fw-semibold">{{ $enr->first_name }} {{ $enr->surname }}</div>
                                                <small class="text-muted">{{ $enr->parent_email }}</small>
                                            </td>
                                            <td>
                                                <div>{{ $enr->branch?->name }}</div>
                                                <span class="badge bg-info-subtle text-info text-capitalize">
                                                    {{ is_object($enr->program) ? $enr->program->value : $enr->program }}
                                                </span>
                                            </td>
                                            <td>
                                                @if ($enr->payment_status === 'paid')
                                                    <span class="badge bg-success">Paid</span>
                                                @elseif ($enr->payment_status === 'failed')
                                                    <span class="badge bg-danger">Failed</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">{{ ucfirst($enr->payment_status ?? 'unpaid') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php $st = is_object($enr->status) ? $enr->status->value : $enr->status; @endphp
                                                <span class="badge bg-secondary-subtle text-dark text-capitalize">{{ $st }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">No enrollment applications yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                        <h5 class="mb-0 fw-semibold">Recent Security & Audit Trail</h5>
                        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-secondary">Full Log</a>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            @forelse ($recent_audit_logs as $log)
                                <li class="list-group-item px-4 py-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-primary-subtle text-primary">{{ $log->action }}</span>
                                        <small class="text-muted">{{ $log->created_at?->diffForHumans() }}</small>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        IP: {{ $log->ip_address ?? '127.0.0.1' }} · {{ class_basename($log->auditable_type ?? 'System') }}
                                    </div>
                                </li>
                            @empty
                                <li class="list-group-item text-center py-4 text-muted">No audit logs recorded yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                var el = document.querySelector("#program-donut-chart");
                if (!el || typeof ApexCharts === 'undefined') return;
                var seriesData = [{{ $nursery_students }}, {{ $primary_students }}, {{ $secondary_students }}];
                var total = seriesData.reduce((a, b) => a + b, 0);
                var options = {
                    series: total > 0 ? seriesData : [1, 1, 1],
                    chart: { type: 'donut', height: 220 },
                    labels: ['Nursery', 'Primary', 'Secondary'],
                    colors: ['#40B69E', '#2563eb', '#f59e0b'],
                    legend: { position: 'bottom' },
                    dataLabels: { enabled: false }
                };
                new ApexCharts(el, options).render();
            });
        </script>
    @endpush
@endsection
