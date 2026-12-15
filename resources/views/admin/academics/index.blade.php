@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <!-- Header & Quick Action Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Academic Structure & Curriculum</h4>
            <p class="text-muted mb-0">
                Manage academic sessions, classes, section arms, subjects, and physical classrooms across
                <strong>{{ session('admin_selected_branch_id') ? 'Selected Campus' : 'All Campuses' }}</strong>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addSessionModal">
                <i class="ti ti-calendar-plus"></i> New Session
            </button>
            <button class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addClassModal">
                <i class="ti ti-school"></i> New Class
            </button>
            <button class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                <i class="ti ti-layout-grid-add"></i> New Section
            </button>
            <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                <i class="ti ti-book"></i> New Subject
            </button>
            <button class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addClassroomModal">
                <i class="ti ti-door"></i> New Classroom
            </button>
        </div>
    </div>

    <!-- Summary KPI Strip -->
    @php
        $totalSectionsCount = $classes->sum(fn ($c) => $c->sections->count());
        $currentSessionsCount = $sessions->where('is_current', true)->count();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-primary-subtle">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <p class="fw-semibold text-primary mb-1 small">Academic Sessions</p>
                        <h4 class="fw-bold text-primary mb-0">{{ $sessions->count() }}</h4>
                        <small class="text-muted">{{ $currentSessionsCount }} Active Current</small>
                    </div>
                    <span class="rounded-circle bg-primary text-white p-3 d-inline-flex">
                        <i class="ti ti-calendar-event fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-info-subtle">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <p class="fw-semibold text-info mb-1 small">School Classes</p>
                        <h4 class="fw-bold text-info mb-0">{{ $classes->count() }}</h4>
                        <small class="text-muted">{{ $totalSectionsCount }} Section Arms</small>
                    </div>
                    <span class="rounded-circle bg-info text-white p-3 d-inline-flex">
                        <i class="ti ti-school fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-warning-subtle">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <p class="fw-semibold text-warning mb-1 small">Curriculum Subjects</p>
                        <h4 class="fw-bold text-warning mb-0">{{ $subjects->count() }}</h4>
                        <small class="text-muted">Theory & Practical</small>
                    </div>
                    <span class="rounded-circle bg-warning text-white p-3 d-inline-flex">
                        <i class="ti ti-books fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-success-subtle">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <p class="fw-semibold text-success mb-1 small">Physical Classrooms</p>
                        <h4 class="fw-bold text-success mb-0">{{ $classrooms->count() }}</h4>
                        <small class="text-muted">Total Seat Capacity: {{ number_format((int) $classrooms->sum('capacity')) }}</small>
                    </div>
                    <span class="rounded-circle bg-success text-white p-3 d-inline-flex">
                        <i class="ti ti-building fs-6"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 1: Academic Sessions & Classes/Sections -->
    <div class="row g-3 mb-4">
        <!-- Academic Sessions -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <div>
                        <h5 class="mb-0 fw-semibold">Academic Sessions</h5>
                        <small class="text-muted">Session calendars configured per campus</small>
                    </div>
                    <button class="btn btn-sm btn-light text-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addSessionModal">
                        <i class="ti ti-plus me-1"></i> Add Session
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Session</th>
                                    <th>Campus</th>
                                    <th>Duration</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sessions as $session)
                                    <tr>
                                        <td class="ps-4 fw-bold text-dark">{{ $session->name }}</td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary text-uppercase">
                                                {{ $session->branch?->code ?? 'All' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="small text-muted text-nowrap">
                                                <i class="ti ti-calendar me-1"></i>{{ $session->start_date?->format('d M Y') }} – {{ $session->end_date?->format('d M Y') }}
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            @if($session->is_current)
                                                <span class="badge bg-success-subtle text-success">
                                                    <i class="ti ti-circle-check me-1"></i>Current Session
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary">Archived</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">No academic sessions configured yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Classes & Sections -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <div>
                        <h5 class="mb-0 fw-semibold">Classes & Section Arms</h5>
                        <small class="text-muted">Nursery, Primary, and Secondary class groups</small>
                    </div>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-light text-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addClassModal">
                            <i class="ti ti-plus me-1"></i> Class
                        </button>
                        <button class="btn btn-sm btn-light text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                            <i class="ti ti-plus me-1"></i> Section
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Class Name</th>
                                    <th>Program</th>
                                    <th>Campus</th>
                                    <th class="pe-4">Sections (Capacity)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($classes as $classModel)
                                    @php
                                        $progVal = $classModel->program instanceof \BackedEnum ? $classModel->program->value : (string) $classModel->program;
                                        $progBadge = match($progVal) {
                                            'nursery' => 'bg-success-subtle text-success',
                                            'primary' => 'bg-info-subtle text-info',
                                            'secondary' => 'bg-warning-subtle text-warning',
                                            default => 'bg-primary-subtle text-primary',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="ps-4 fw-bold text-dark">{{ $classModel->name }}</td>
                                        <td>
                                            <span class="badge {{ $progBadge }} text-capitalize">
                                                {{ $progVal ?: 'General' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border text-uppercase">
                                                {{ $classModel->branch?->code }}
                                            </span>
                                        </td>
                                        <td class="pe-4">
                                            @forelse($classModel->sections as $section)
                                                <span class="badge bg-primary-subtle text-primary me-1 mb-1">
                                                    {{ $section->name }} ({{ $section->capacity ?? '∞' }})
                                                </span>
                                            @empty
                                                <span class="text-muted small">No sections yet</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">No classes created yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: Subjects & Physical Classrooms -->
    <div class="row g-3">
        <!-- Subjects -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <div>
                        <h5 class="mb-0 fw-semibold">Curriculum Subjects ({{ $subjects->count() }})</h5>
                        <small class="text-muted">Subjects available for class assignment and grading</small>
                    </div>
                    <button class="btn btn-sm btn-light text-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                        <i class="ti ti-plus me-1"></i> Add Subject
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Subject Code</th>
                                    <th>Subject Name</th>
                                    <th>Type</th>
                                    <th class="text-end pe-4">Campus</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($subjects as $subject)
                                    <tr>
                                        <td class="ps-4"><code>{{ $subject->code }}</code></td>
                                        <td class="fw-semibold text-dark">{{ $subject->name }}</td>
                                        <td>
                                            <span class="badge bg-warning-subtle text-warning text-uppercase">
                                                {{ $subject->type }}
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <span class="badge bg-light text-dark border text-uppercase">
                                                {{ $subject->branch?->code }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">No subjects configured yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Classrooms -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <div>
                        <h5 class="mb-0 fw-semibold">Physical Classrooms ({{ $classrooms->count() }})</h5>
                        <small class="text-muted">Lecture halls, labs & learning rooms</small>
                    </div>
                    <button class="btn btn-sm btn-light text-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addClassroomModal">
                        <i class="ti ti-plus me-1"></i> Add Room
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Room Name</th>
                                    <th>Seat Capacity</th>
                                    <th class="text-end pe-4">Campus</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($classrooms as $room)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-dark">{{ $room->name }}</td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success">
                                                {{ $room->capacity ?? 'N/A' }} seats
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <span class="badge bg-light text-dark border text-uppercase">
                                                {{ $room->branch?->code }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">No classrooms created yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Session Modal -->
<div class="modal fade" id="addSessionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.academics.sessions.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Create Academic Session</h5>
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
                        <label class="form-label fw-semibold">Session Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. 2026/2027" required>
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
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_current" value="1" id="isCurrentSession" checked>
                        <label class="form-check-label" for="isCurrentSession">Set as Current Active Session for Campus</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Session</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Class Modal -->
<div class="modal fade" id="addClassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.academics.classes.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Create School Class</h5>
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
                        <label class="form-label fw-semibold">Class Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Primary 1, JSS 1, Nursery 2" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Program <span class="text-danger">*</span></label>
                        <select name="program" class="form-select" required>
                            <option value="nursery">Nursery / Early Years</option>
                            <option value="primary" selected>Primary</option>
                            <option value="secondary">Secondary</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Class</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Section Modal -->
<div class="modal fade" id="addSectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.academics.sections.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Create Class Section</h5>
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
                        <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                        <select name="class_model_id" class="form-select" required>
                            @foreach($classes as $classModel)
                                <option value="{{ $classModel->id }}">{{ $classModel->name }} ({{ strtoupper($classModel->branch?->code ?? '') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label fw-semibold">Section Arm Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Gold, Silver, Arm A" required>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label fw-semibold">Seat Capacity</label>
                            <input type="number" name="capacity" class="form-control" value="30" min="1">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.academics.subjects.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Create Subject</h5>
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
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-semibold">Subject Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Mathematics" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="MTH101" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Subject Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="theory">Theory</option>
                            <option value="practical">Practical</option>
                            <option value="both">Theory & Practical</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Classroom Modal -->
<div class="modal fade" id="addClassroomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.academics.classrooms.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add Physical Classroom</h5>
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
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-semibold">Room Name / Number <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Block A - Room 102" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Capacity</label>
                            <input type="number" name="capacity" class="form-control" value="35" min="1">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Classroom</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
