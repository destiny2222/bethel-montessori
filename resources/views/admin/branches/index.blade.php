@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1">Campuses / Branches Management</h4>
            <p class="text-muted mb-0">Create, edit, and control active status for all school branches</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createBranchModal">
            <i class="ti ti-plus me-1"></i> New Branch / Campus
        </button>
    </div>

    <div class="row g-3">
        @foreach ($branches as $branch)
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                        <div>
                            <h5 class="mb-0 fw-bold">
                                {{ $branch->name }}
                                <code class="ms-2 fs-3">({{ strtoupper($branch->code) }})</code>
                            </h5>
                        </div>
                        <div class="d-flex gap-2">
                            @if ($branch->is_main)
                                <span class="badge bg-primary">Main Campus</span>
                            @endif
                            @if ($branch->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.branches.update', $branch) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold">Branch Name</label>
                                    <input type="text" name="name" class="form-control" value="{{ $branch->name }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Code</label>
                                    <input type="text" name="code" class="form-control" value="{{ $branch->code }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ $branch->email }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{ $branch->phone }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Address</label>
                                    <input type="text" name="address" class="form-control" value="{{ $branch->address }}">
                                </div>
                                <div class="col-12 d-flex align-items-center justify-content-between pt-2">
                                    <div class="d-flex gap-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active_{{ $branch->id }}" {{ $branch->is_active ? 'checked' : '' }}>
                                            <label class="form-check-label" for="active_{{ $branch->id }}">Active</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_main" value="1" id="main_{{ $branch->id }}" {{ $branch->is_main ? 'checked' : '' }}>
                                            <label class="form-check-label" for="main_{{ $branch->id }}">Main Headquarters</label>
                                        </div> 
                                    </div>
                                    @if (!$branch->is_main)
                                        <form action="{{ route('admin.branches.delete', $branch) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this branch? This action cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    @endif
                                    <button type="submit" class="btn btn-sm btn-primary px-3">Save Changes</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="card-footer bg-light d-flex justify-content-around text-center py-2">
                        <div>
                            <small class="text-muted d-block">Students</small>
                            <strong>{{ number_format($branch->students_count) }}</strong>
                        </div>
                        <div>
                            <small class="text-muted d-block">Staff</small>
                            <strong>{{ number_format($branch->staff_count) }}</strong>
                        </div>
                        <div>
                            <small class="text-muted d-block">Portal Users</small>
                            <strong>{{ number_format($branch->users_count) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Create Branch Modal -->
<div class="modal fade" id="createBranchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Create New Campus / Branch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.branches.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Branch Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Victoria Island Campus" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Short Code</label>
                        <input type="text" name="code" class="form-control" placeholder="e.g. vi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="vi@school.test">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="08001000003">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <input type="text" name="address" class="form-control" placeholder="Campus physical address">
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        <label class="form-check-label">Active Immediately</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Branch</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
