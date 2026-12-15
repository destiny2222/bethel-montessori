@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1">Parents & Guardians Directory</h4>
            <p class="text-muted mb-0">View guardians and their linked wards across branches</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Guardian Name</th>
                            <th>Contact</th>
                            <th>Relationship & Occupation</th>
                            <th>Campus</th>
                            <th>Linked Students / Wards</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guardians as $guardian)
                            <tr>
                                <td class="ps-4 fw-bold">{{ $guardian->name }}</td>
                                <td>
                                    <div>{{ $guardian->email ?? 'N/A' }}</div>
                                    <small class="text-muted">{{ $guardian->phone }}</small>
                                </td>
                                <td>
                                    <span class="text-capitalize">{{ $guardian->relationship ?? 'Parent' }}</span>
                                    <div class="small text-muted">{{ $guardian->occupation ?? '' }}</div>
                                </td>
                                <td>{{ $guardian->branch?->name }}</td>
                                <td>
                                    @foreach ($guardian->students as $ward)
                                        <span class="badge bg-primary-subtle text-primary me-1">
                                            {{ $ward->first_name }} {{ $ward->surname }} ({{ $ward->admission_number }})
                                        </span>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No guardians recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">
            {{ $guardians->links() }}
        </div>
    </div>
</div>
@endsection
