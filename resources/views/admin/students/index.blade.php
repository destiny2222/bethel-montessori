@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1">Students Directory</h4>
            <p class="text-muted mb-0">Manage admitted students, multi-class assignments, and promotions across branches</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createStudentModal">
            <i class="ti ti-plus me-1"></i> Admit New Student
        </button>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.students.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by admission no, first name, or surname..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="program" class="form-select form-select-sm">
                        <option value="">All Programs</option>
                        <option value="nursery" {{ request('program') === 'nursery' ? 'selected' : '' }}>Nursery</option>
                        <option value="primary" {{ request('program') === 'primary' ? 'selected' : '' }}>Primary</option>
                        <option value="secondary" {{ request('program') === 'secondary' ? 'selected' : '' }}>Secondary</option>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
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
                            <th class="ps-4">Admission No.</th>
                            <th>Student Name</th>
                            <th>Campus & Program</th>
                            <th>Current Class</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Assign / Promote Class</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            @php
                                $prog = is_object($student->program) ? $student->program->value : $student->program;
                                $currentClass = $student->studentClasses->firstWhere('is_current', true) ?? $student->studentClasses->first();
                            @endphp
                            <tr>
                                <td class="ps-4"><code>{{ $student->admission_number }}</code></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($student->profile_picture_url)
                                            <img src="{{ $student->profile_picture_url }}" alt="{{ $student->first_name }}" class="rounded-circle object-fit-cover" width="38" height="38">
                                        @else
                                            <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center text-uppercase" style="width: 38px; height: 38px; font-size: 13px;">
                                                {{ substr($student->first_name, 0, 1) }}{{ substr($student->surname, 0, 1) }}
                                            </span>
                                        @endif
                                        <div>
                                            <div class="fw-bold text-dark">{{ $student->first_name }} {{ $student->middle_name }} {{ $student->surname }}</div>
                                            <small class="text-muted text-capitalize d-block">{{ $student->gender }} · DOB: {{ $student->dob?->format('Y-m-d') ?? 'N/A' }}</small>
                                            @if($student->address)
                                                <small class="text-muted text-truncate d-block" style="max-width: 220px;" title="{{ $student->address }}">
                                                    <i class="ti ti-map-pin me-1"></i>{{ $student->address }}
                                                </small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>{{ $student->branch?->name }}</div>
                                    <span class="badge bg-info-subtle text-info text-capitalize">{{ $prog }}</span>
                                </td>
                                <td>
                                    @if ($currentClass)
                                        <span class="badge bg-primary-subtle text-primary">
                                            {{ $currentClass->classModel?->name }}
                                            {{ $currentClass->section ? '('.$currentClass->section->name.')' : '' }}
                                        </span>
                                    @else
                                        <span class="text-muted small">Not Assigned</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success text-capitalize">{{ $student->status }}</span>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#assignClassModal_{{ $student->id }}">
                                        <i class="ti ti-arrows-up-right me-1"></i> Assign / Promote
                                    </button>

                                    <!-- Assign / Promote Modal -->
                                    <div class="modal fade text-start" id="assignClassModal_{{ $student->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Assign / Promote: {{ $student->first_name }} {{ $student->surname }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="{{ route('admin.students.assign-class', $student->id) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Academic Session</label>
                                                            <select name="academic_session_id" class="form-select" required>
                                                                @foreach ($sessions as $s)
                                                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Class</label>
                                                            <select name="class_model_id" class="form-select" required>
                                                                @foreach ($classes as $c)
                                                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Section (Optional)</label>
                                                            <select name="section_id" class="form-select">
                                                                <option value="">None</option>
                                                                @foreach ($sections as $sec)
                                                                    <option value="{{ $sec->id }}">{{ $sec->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Roll Number (Optional)</label>
                                                            <input type="text" name="roll_number" class="form-control">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Save Assignment</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No students found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">
            {{ $students->links() }}
        </div>
    </div>
</div>

<!-- Create Student Modal -->
<div class="modal fade" id="createStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Admit New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.students.store') }}" method="POST" enctype="multipart/form-data">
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
                            <label class="form-label fw-semibold">Program</label>
                            <select name="program" class="form-select" required>
                                <option value="nursery">Nursery</option>
                                <option value="primary">Primary</option>
                                <option value="secondary">Secondary</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Surname</label>
                            <input type="text" name="surname" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Gender</label>
                            <select name="gender" class="form-select" required>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Date of Birth</label>
                            <input type="date" name="dob" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Profile Picture / Passport</label>
                            <input type="file" name="profile_picture" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Custom Admission No (Optional)</label>
                            <input type="text" name="admission_number" class="form-control" placeholder="e.g. GRA/2026/0010">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Residential Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Street address, city, state..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
