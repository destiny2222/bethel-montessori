@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1">Staff Directory</h4>
            <p class="text-muted mb-0">Manage teaching, accounting, and administrative staff members</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createStaffModal">
            <i class="ti ti-plus me-1"></i> Add Staff Member
        </button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Employee ID</th>
                            <th>Full Name</th>
                            <th>Designation & Dept</th>
                            <th>Campus</th>
                            <th>Email & Phone</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($staffMembers as $staff)
                            <tr>
                                <td class="ps-4"><code>{{ $staff->employee_number ?? $staff->employee_id }}</code></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($staff->profile_picture_url)
                                            <img src="{{ $staff->profile_picture_url }}" alt="{{ $staff->first_name }}" class="rounded-circle object-fit-cover" width="38" height="38">
                                        @else
                                            <span class="rounded-circle bg-info-subtle text-info fw-bold d-inline-flex align-items-center justify-content-center text-uppercase" style="width: 38px; height: 38px; font-size: 13px;">
                                                {{ substr($staff->first_name, 0, 1) }}{{ substr($staff->surname ?? $staff->last_name ?? '', 0, 1) }}
                                            </span>
                                        @endif
                                        <div>
                                            <div class="fw-bold text-dark">{{ $staff->first_name }} {{ $staff->surname ?? $staff->last_name }}</div>
                                            <small class="text-muted text-capitalize">{{ $staff->gender ?? 'Staff' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>{{ $staff->designation }}</div>
                                    <small class="text-muted">{{ $staff->department }}</small>
                                </td>
                                <td>{{ $staff->branch?->name }}</td>
                                <td>
                                    <div>{{ $staff->email }}</div>
                                    <small class="text-muted d-block">{{ $staff->phone }}</small>
                                    @if($staff->address)
                                        <small class="text-muted text-truncate d-block" style="max-width: 200px;" title="{{ $staff->address }}">
                                            <i class="ti ti-map-pin me-1"></i>{{ $staff->address }}
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success text-capitalize">{{ $staff->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No staff members recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">
            {{ $staffMembers->links() }}
        </div>
    </div>
</div>

<!-- Create Staff Modal -->
<div class="modal fade" id="createStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add New Staff Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.staff.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Campus</label>
                            <select name="branch_id" class="form-select" required>
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Portal Role</label>
                            <select name="role" class="form-select" required>
                                @foreach ($roles as $r)
                                    <option value="{{ $r->name }}" {{ $r->name === 'teacher' ? 'selected' : '' }}>{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Designation</label>
                            <input type="text" name="designation" class="form-control" placeholder="e.g. Senior Teacher" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Department</label>
                            <input type="text" name="department" class="form-control" placeholder="e.g. Sciences">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Profile Picture / Passport</label>
                            <input type="file" name="profile_picture" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Initial Portal Password</label>
                            <input type="password" name="password" class="form-control" required minlength="6">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Residential Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Street address, city, state..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
