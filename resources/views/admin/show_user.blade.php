@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1">Manage User: {{ $user->name }}</h4>
            <p class="text-muted mb-0">Update role permissions, branch assignments, and account status</p>
        </div>
        <a href="{{ route('admin.user-management') }}" class="btn btn-outline-secondary">
            <i class="ti ti-arrow-left me-1"></i> Back to Users
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold">User Details & Access Control</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name</label>
                                <input type="text" name="name" class="form-control" value="{{ $user->name }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" class="form-control" value="{{ $user->email }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phone</label>
                                <input type="text" name="phone" class="form-control" value="{{ $user->phone }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Primary Branch</label>
                                <select name="branch_id" class="form-select">
                                    @foreach ($branches as $b)
                                        <option value="{{ $b->id }}" {{ $user->branch_id === $b->id ? 'selected' : '' }}>
                                            {{ $b->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Assigned Role (Spatie Permission)</label>
                                @php $currentRole = $user->roles->first()?->name; @endphp
                                <select name="role" class="form-select">
                                    @foreach ($roles as $r)
                                        <option value="{{ $r->name }}" {{ $currentRole === $r->name ? 'selected' : '' }}>
                                            {{ $r->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="user_active" {{ $user->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="user_active">Account Active</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Accessible Campuses (Multi-Branch Access)</label>
                                @php $assignedBranchIds = $user->branches->pluck('id')->all(); @endphp
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach ($branches as $b)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="branch_ids[]" value="{{ $b->id }}"
                                                id="br_{{ $b->id }}" {{ in_array($b->id, $assignedBranchIds, true) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="br_{{ $b->id }}">{{ $b->name }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-12 pt-2">
                                <button type="submit" class="btn btn-primary">Save User & Access</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold text-danger">Danger Zone</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small">Soft-deleting this user revokes portal access across all branches.</p>
                    <form action="{{ route('admin.users.delete', $user->id) }}" method="POST" onsubmit="return confirm('Delete this user?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100">Delete User</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
