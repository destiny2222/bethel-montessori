@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Certificates & Student ID Cards</h4>
            <p class="text-muted mb-0">Issue school testimonials, transfer certificates, and student identity cards</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#generateIdCardModal">
                <i class="ti ti-id-badge-2 me-1"></i> Generate Student ID Card
            </button>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#issueCertificateModal">
                <i class="ti ti-certificate me-1"></i> Issue Student Certificate
            </button>
        </div>
    </div>

    <div class="row g-3">
        <!-- Issued Certificates -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <h5 class="mb-0 fw-semibold">Issued Certificates ({{ $issuedCertificates->count() }})</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Certificate #</th>
                                    <th>Student</th>
                                    <th>Type</th>
                                    <th>Campus</th>
                                    <th class="pe-4">Issue Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($issuedCertificates as $cert)
                                    <tr>
                                        <td class="ps-4"><code>{{ $cert->certificate_number }}</code></td>
                                        <td class="fw-semibold text-dark">{{ $cert->student?->surname }} {{ $cert->student?->first_name }}</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase">{{ $cert->type }}</span></td>
                                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $cert->branch?->code }}</span></td>
                                        <td class="small text-muted text-nowrap pe-4">{{ $cert->issue_date?->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No certificates issued yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student ID Cards -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <h5 class="mb-0 fw-semibold">Student ID Cards ({{ $idCards->count() }})</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Card #</th>
                                    <th>Student</th>
                                    <th>Validity</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($idCards as $card)
                                    <tr>
                                        <td class="ps-4"><code>{{ $card->card_number }}</code></td>
                                        <td class="fw-semibold text-dark">{{ $card->student?->surname }} {{ $card->student?->first_name }}</td>
                                        <td class="small text-muted text-nowrap">
                                            {{ $card->issue_date?->format('M Y') }} – {{ $card->expiry_date?->format('M Y') }}
                                        </td>
                                        <td class="text-end pe-4"><span class="badge bg-success-subtle text-success text-uppercase">{{ $card->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No student ID cards generated yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Issue Certificate Modal -->
<div class="modal fade" id="issueCertificateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.certificates.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Issue Student Certificate</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                        <select name="student_id" class="form-select" required>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}">{{ $student->surname }} {{ $student->first_name }} ({{ $student->admission_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Certificate Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="Testimonial">School Testimonial</option>
                            <option value="Transfer Certificate">Transfer / Leaving Certificate</option>
                            <option value="Graduation Certificate">Graduation Certificate</option>
                            <option value="Award of Excellence">Award of Academic Excellence</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Issue Date <span class="text-danger">*</span></label>
                        <input type="date" name="issue_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Generate Certificate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Generate ID Card Modal -->
<div class="modal fade" id="generateIdCardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('admin.certificates.id-cards.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Generate Student ID Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                        <select name="student_id" class="form-select" required>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}">{{ $student->surname }} {{ $student->first_name }} ({{ $student->admission_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" name="issue_date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Expiry Date <span class="text-danger">*</span></label>
                            <input type="date" name="expiry_date" class="form-control" value="{{ now()->addYear()->toDateString() }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Generate ID Card</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
