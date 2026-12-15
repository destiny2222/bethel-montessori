@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Admission Programs & Dynamic Fees</h4>
            <p class="text-muted mb-0">Create, edit, and manage school admission programs, age brackets, and application fees served to the public frontend.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProgramModal">
                <i class="ti ti-plus me-1"></i> New Admission Program
            </button>
        </div>
    </div>

    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="badge rounded-3 bg-primary-subtle text-primary p-3 me-3">
                        <i class="ti ti-category fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted fs-2">Total Programs</span>
                        <h4 class="fw-bold mb-0 text-dark">{{ $programs->count() }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="badge rounded-3 bg-success-subtle text-success p-3 me-3">
                        <i class="ti ti-circle-check fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted fs-2">Active in Public API</span>
                        <h4 class="fw-bold mb-0 text-dark">{{ $programs->where('is_active', true)->count() }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="badge rounded-3 bg-info-subtle text-info p-3 me-3">
                        <i class="ti ti-currency-naira fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted fs-2">Fee Range</span>
                        <h4 class="fw-bold mb-0 text-dark">
                            ₦{{ number_format((float) $programs->min('fee_amount')) }} – ₦{{ number_format((float) $programs->max('fee_amount')) }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="badge rounded-3 bg-warning-subtle text-warning p-3 me-3">
                        <i class="ti ti-api fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted fs-2">Public Endpoint</span>
                        <p class="fw-semibold mb-0 text-success small">
                            <code>/enrollments/config</code>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Programs Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 fw-semibold text-dark">Configured Admission Programs</h5>
                <span class="badge bg-light text-muted border">{{ $programs->count() }} items</span>
            </div>
            <form action="{{ route('admin.programs.index') }}" method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search programs..." value="{{ request('search') }}">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('admin.programs.index') }}" class="btn btn-sm btn-light">Clear</a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Program Name</th>
                        <th>API Code / Slug</th>
                        <th>Target Age Range</th>
                        <th>Admission Fee</th>
                        <th>Campus Scope</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($programs as $program)
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center">
                                    <div class="badge rounded-2 bg-primary-subtle text-primary p-2 me-2">
                                        <i class="ti ti-school fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">{{ $program->name }}</div>
                                        @if($program->description)
                                            <small class="text-muted text-truncate d-inline-block" style="max-width: 250px;">{{ $program->description }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <code class="badge bg-light text-primary border px-2 py-1 fs-2">{{ $program->code }}</code>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <i class="ti ti-user me-1 text-muted"></i>{{ $program->age_range }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold text-success fs-3">
                                    ₦{{ number_format((float) $program->fee_amount) }}
                                </span>
                            </td>
                            <td>
                                @if($program->branch)
                                    <span class="badge bg-secondary-subtle text-secondary">
                                        {{ $program->branch->name }}
                                    </span>
                                @else
                                    <span class="badge bg-info-subtle text-info">
                                        All Campuses (Global)
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($program->is_active)
                                    <span class="badge bg-success-subtle text-success">
                                        <i class="ti ti-circle-check me-1"></i>Active
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger">
                                        <i class="ti ti-circle-x me-1"></i>Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editProgramModal_{{ $program->id }}">
                                        <i class="ti ti-edit me-1"></i>Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteProgramModal_{{ $program->id }}">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Program Modal -->
                        <div class="modal fade" id="editProgramModal_{{ $program->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <div class="modal-header bg-light">
                                        <h5 class="modal-title fw-bold">Edit Admission Program</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="{{ route('admin.programs.update', $program) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Campus / Branch</label>
                                                <select name="branch_id" class="form-select">
                                                    <option value="" {{ is_null($program->branch_id) ? 'selected' : '' }}>All Campuses (Global)</option>
                                                    @foreach($branches as $b)
                                                        <option value="{{ $b->id }}" {{ $program->branch_id === $b->id ? 'selected' : '' }}>
                                                            {{ $b->name }} ({{ strtoupper($b->code) }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Program Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control" value="{{ $program->name }}" required>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">API Code / Slug <span class="text-danger">*</span></label>
                                                    <input type="text" name="code" class="form-control" value="{{ $program->code }}" required>
                                                    <small class="text-muted">e.g. <code>nursery</code>, <code>primary</code>, <code>secondary</code></small>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Age Range <span class="text-danger">*</span></label>
                                                    <input type="text" name="age_range" class="form-control" value="{{ $program->age_range }}" required>
                                                    <small class="text-muted">e.g. <code>5 – 11 Years</code></small>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Admission Fee (₦) <span class="text-danger">*</span></label>
                                                    <input type="number" step="0.01" name="fee_amount" class="form-control" value="{{ $program->fee_amount }}" required min="0">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Sort Order</label>
                                                    <input type="number" name="sort_order" class="form-control" value="{{ $program->sort_order }}">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Description</label>
                                                <textarea name="description" class="form-control" rows="2">{{ $program->description }}</textarea>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive_{{ $program->id }}" {{ $program->is_active ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="isActive_{{ $program->id }}">Active (Published to public `/enrollments/config`)</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Delete Program Modal -->
                        <div class="modal fade" id="deleteProgramModal_{{ $program->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <div class="modal-header bg-danger-subtle">
                                        <h5 class="modal-title fw-bold text-danger">Delete Admission Program</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="{{ route('admin.programs.delete', $program) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <div class="modal-body">
                                            <p>Are you sure you want to delete the admission program <strong>"{{ $program->name }}"</strong> (<code>{{ $program->code }}</code>)?</p>
                                            <p class="text-muted small mb-0">This program will no longer appear in the public online enrollment form.</p>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger">Confirm Delete</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="ti ti-folder-off fs-1 d-block mb-2"></i>
                                No admission programs found. Click <strong>"New Admission Program"</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Program Modal -->
<div class="modal fade" id="createProgramModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Create New Admission Program</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.programs.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Campus / Branch</label>
                        <select name="branch_id" class="form-select">
                            <option value="">All Campuses (Global)</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ $selectedBranch?->id === $b->id ? 'selected' : '' }}>
                                    {{ $b->name }} ({{ strtoupper($b->code) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Program Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Creche & Toddler Daycare" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">API Code / Slug <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="e.g. creche" required>
                            <small class="text-muted">Used by frontend <code>/enroll</code> dropdown</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Age Range <span class="text-danger">*</span></label>
                            <input type="text" name="age_range" class="form-control" placeholder="e.g. 6 Months – 2 Years" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Admission Fee (₦) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="fee_amount" class="form-control" placeholder="e.g. 20000" required min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Brief outline of curriculum or program scope..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newProgramActive" checked>
                        <label class="form-check-label fw-semibold" for="newProgramActive">Active (Publish immediately to public API)</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Program</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
