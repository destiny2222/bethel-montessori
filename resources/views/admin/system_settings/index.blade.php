@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">School Settings & Academic Holidays</h4>
            <p class="text-muted mb-0">Configure campus identity, online enrollment fee amount, attendance modes, and holidays</p>
        </div>
    </div>

    <div class="row g-3">
        <!-- Branch Settings Form -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold">General & Enrollment Configuration</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Campus / Branch <span class="text-danger">*</span></label>
                            <select name="branch_id" class="form-select" required>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ $selectedBranch?->id === $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }} ({{ strtoupper($branch->code) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">School Display Name <span class="text-danger">*</span></label>
                            <input type="text" name="school_name" class="form-control"
                                value="{{ $settings['school_name'] ?? 'The Blooming Academy' }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">School Motto</label>
                            <input type="text" name="school_motto" class="form-control"
                                value="{{ $settings['school_motto'] ?? 'Excellence & Character' }}">
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Currency <span class="text-danger">*</span></label>
                                <input type="text" name="currency" class="form-control"
                                    value="{{ $settings['currency'] ?? 'NGN' }}" required>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label fw-semibold">Online Enrollment Fee <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="enrollment_fee" class="form-control"
                                    value="{{ $settings['enrollment_fee'] ?? 25000 }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Attendance Mode <span class="text-danger">*</span></label>
                            <select name="attendance_mode" class="form-select" required>
                                @php $attMode = $settings['attendance_mode'] ?? 'both'; @endphp
                                <option value="daily" {{ $attMode === 'daily' ? 'selected' : '' }}>Daily Roll Call Only</option>
                                <option value="subject" {{ $attMode === 'subject' ? 'selected' : '' }}>Subject-by-Subject Only</option>
                                <option value="both" {{ $attMode === 'both' ? 'selected' : '' }}>Both Daily & Subject Attendance</option>
                            </select>
                        </div> 

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-device-floppy me-1"></i>Save School Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Academic Calendar Holidays -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <h5 class="mb-0 fw-semibold">Academic Calendar & Holidays ({{ $holidays->count() }})</h5>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
                        <i class="ti ti-calendar-plus me-1"></i> Add Holiday
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Holiday Title</th>
                                    <th>Campus</th>
                                    <th class="pe-4">Dates</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($holidays as $holiday)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $holiday->title }}</div>
                                            @if($holiday->description)
                                                <small class="text-muted">{{ $holiday->description }}</small>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $holiday->branch?->code }}</span></td>
                                        <td class="small text-muted text-nowrap pe-4">
                                            {{ $holiday->start_date?->format('d M Y') }} – {{ $holiday->end_date?->format('d M Y') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-4 text-muted">No holidays added to the calendar yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Holiday Modal -->
<div class="modal fade" id="addHolidayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.settings.holidays.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add Academic Holiday</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Campus / Branch <span class="text-danger">*</span></label>
                        <select name="branch_id" class="form-select" required>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }} ({{ strtoupper($branch->code) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Holiday Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Mid-Term Break" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control" placeholder="Optional note">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Holiday</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
