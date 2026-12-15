@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Examinations, Grading & Marks</h4>
            <p class="text-muted mb-0">Manage term examinations, grading scales, online CBT exams, and student mark sheets</p>
        </div>
        <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addExamModal">
            <i class="ti ti-circle-plus"></i> Schedule New Exam
        </button>
    </div>

    <div class="row g-3 mb-4">
        <!-- Scheduled Exams -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <h5 class="mb-0 fw-semibold">Scheduled Examinations ({{ $exams->count() }})</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Exam Title</th>
                                    <th>Session</th>
                                    <th>Campus</th>
                                    <th>Dates</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($exams as $exam)
                                    <tr>
                                        <td class="ps-4 fw-bold text-dark">{{ $exam->name }}</td>
                                        <td>{{ $exam->academicSession?->name ?? '—' }}</td>
                                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $exam->branch?->code }}</span></td>
                                        <td class="small text-muted text-nowrap">
                                            {{ $exam->start_date?->format('d M Y') }} – {{ $exam->end_date?->format('d M Y') }}
                                        </td>
                                        <td class="text-end pe-4">
                                            @if($exam->is_published)
                                                <span class="badge bg-success-subtle text-success">Published</span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning">Draft</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No exams scheduled yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grade Scales -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold">Grading Scale ({{ $gradeScales->count() }})</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Grade</th>
                                    <th>Score Range</th>
                                    <th>Point</th>
                                    <th class="pe-4">Remark</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($gradeScales as $scale)
                                    <tr>
                                        <td class="ps-4"><span class="badge bg-primary">{{ $scale->grade }}</span></td>
                                        <td class="text-nowrap">{{ $scale->min_score }}% – {{ $scale->max_score }}%</td>
                                        <td>{{ $scale->grade_point }}</td>
                                        <td class="text-muted pe-4">{{ $scale->remark }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No grade scales configured.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Recent Student Marks -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold">Recent Student Marks</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Student</th>
                                    <th>Exam</th>
                                    <th>Subject</th>
                                    <th>Total Score</th>
                                    <th class="text-end pe-4">Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentMarks as $mark)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-dark">{{ $mark->student?->surname }} {{ $mark->student?->first_name }}</td>
                                        <td>{{ $mark->exam?->name ?? '—' }}</td>
                                        <td>{{ $mark->subject?->name ?? '—' }}</td>
                                        <td class="fw-bold">{{ $mark->total_score }}</td>
                                        <td class="text-end pe-4"><span class="badge bg-success-subtle text-success">{{ $mark->grade ?? '—' }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No student marks recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Online CBT Exams -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold">Online CBT Exams ({{ $onlineExams->count() }})</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Title</th>
                                    <th>Class / Subject</th>
                                    <th>Duration</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($onlineExams as $cbt)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-dark">{{ $cbt->title }}</td>
                                        <td class="small">{{ $cbt->classModel?->name }} / {{ $cbt->subject?->name }}</td>
                                        <td class="text-nowrap">{{ $cbt->duration_minutes }} mins</td>
                                        <td class="text-end pe-4">
                                            <span class="badge {{ $cbt->is_published ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $cbt->is_published ? 'Live' : 'Draft' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No CBT exams created.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Exam Modal -->
<div class="modal fade" id="addExamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.examinations.exams.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Schedule New Examination</h5>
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
                        <label class="form-label fw-semibold">Academic Session <span class="text-danger">*</span></label>
                        <select name="academic_session_id" class="form-select" required>
                            @foreach($sessions as $session)
                                <option value="{{ $session->id }}">{{ $session->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Exam Title <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. First Term Examination 2026/2027" required>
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
                    <button type="submit" class="btn btn-primary">Create Examination</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
