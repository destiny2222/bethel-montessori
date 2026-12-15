@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Student Attendance Monitor</h4>
            <p class="text-muted mb-0">Track daily roll calls, subject-level attendance, and punctuality across campuses</p>
        </div>
        <form action="{{ route('admin.attendance.index') }}" method="GET" class="d-flex align-items-center gap-2">
            <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
            <button type="submit" class="btn btn-primary btn-sm text-nowrap">
                <i class="ti ti-filter me-1"></i> Filter Date
            </button>
            @if(request('date'))
                <a href="{{ route('admin.attendance.index') }}" class="btn btn-light btn-sm">Clear</a>
            @endif
        </form>
    </div>

    <!-- Attendance KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-success-subtle">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <p class="fw-semibold text-success mb-1 small">Present</p>
                        <h3 class="mb-0 fw-bold text-success">{{ number_format((int) ($summary['present'] ?? 0)) }}</h3>
                    </div>
                    <span class="rounded-circle bg-success text-white p-3 d-inline-flex">
                        <i class="ti ti-user-check fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-danger-subtle">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <p class="fw-semibold text-danger mb-1 small">Absent</p>
                        <h3 class="mb-0 fw-bold text-danger">{{ number_format((int) ($summary['absent'] ?? 0)) }}</h3>
                    </div>
                    <span class="rounded-circle bg-danger text-white p-3 d-inline-flex">
                        <i class="ti ti-user-x fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-warning-subtle">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <p class="fw-semibold text-warning mb-1 small">Late</p>
                        <h3 class="mb-0 fw-bold text-warning">{{ number_format((int) ($summary['late'] ?? 0)) }}</h3>
                    </div>
                    <span class="rounded-circle bg-warning text-white p-3 d-inline-flex">
                        <i class="ti ti-clock-exclamation fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-info-subtle">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <p class="fw-semibold text-info mb-1 small">Half Day</p>
                        <h3 class="mb-0 fw-bold text-info">{{ number_format((int) ($summary['half_day'] ?? 0)) }}</h3>
                    </div>
                    <span class="rounded-circle bg-info text-white p-3 d-inline-flex">
                        <i class="ti ti-clock-hour-4 fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
            <h5 class="mb-0 fw-semibold">Attendance Records</h5>
            <span class="badge bg-primary-subtle text-primary">{{ $attendances->total() }} entries</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Student</th>
                            <th>Campus</th>
                            <th>Class</th>
                            <th>Subject / Mode</th>
                            <th>Status</th>
                            <th class="pe-4">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attendances as $record)
                            <tr>
                                <td class="ps-4 fw-semibold text-nowrap">{{ $record->attendance_date?->format('d M Y') }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $record->student?->surname }} {{ $record->student?->first_name }}</div>
                                    <small class="text-muted">{{ $record->student?->admission_number }}</small>
                                </td>
                                <td><span class="badge bg-light text-dark border text-uppercase">{{ $record->branch?->code }}</span></td>
                                <td>{{ $record->classModel?->name ?? '—' }}</td>
                                <td>{{ $record->subject?->name ?? 'Daily Roll Call' }}</td>
                                <td>
                                    @php
                                        $statusVal = $record->status instanceof \BackedEnum ? $record->status->value : (string) $record->status;
                                        $badge = match($statusVal) {
                                            'present' => 'bg-success-subtle text-success',
                                            'absent' => 'bg-danger-subtle text-danger',
                                            'late' => 'bg-warning-subtle text-warning',
                                            default => 'bg-info-subtle text-info',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }} text-uppercase">{{ str_replace('_', ' ', $statusVal) }}</span>
                                </td>
                                <td class="text-muted small pe-4">{{ $record->remarks ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No attendance records found for the selected filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($attendances->hasPages())
            <div class="card-footer bg-transparent">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
