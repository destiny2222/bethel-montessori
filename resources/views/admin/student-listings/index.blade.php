@extends('layouts.master')
@section('content')
    <div class="card w-100 position-relative overflow-hidden">
        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0">Student Room Listings</h4>
        </div>

        <div class="card-body p-4">
            <div class="table-responsive mb-4 border rounded-1">
                <table class="table text-nowrap mb-0 align-middle">
                    <thead class="text-dark fs-4 bg-light">
                        <tr>
                            <th>#</th>
                            <th>Headline</th>
                            <th>User</th>
                            <th>Budget</th>
                            <th>Visibility</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($listings as $listing)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <h6 class="fs-4 fw-semibold mb-0">{{ Str::limit($listing->headline, 40) }}</h6>
                                    <span class="fs-2 text-muted">{{ $listing->address }}</span>
                                </td>
                                <td>{{ $listing->user->name }}</td>
                                <td>₦{{ number_format($listing->budget) }}</td>
                                <td>
                                    @if($listing->visibility)
                                        <span class="badge bg-success-subtle text-success">Visible</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Hidden</span>
                                    @endif
                                </td>
                                <td>
                                    @if($listing->is_rented)
                                        <span class="badge bg-info-subtle text-info">Rented</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">Available</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('admin.student-listings.show', $listing->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                        <form action="{{ route('admin.student-listings.toggle', $listing->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                                {{ $listing->visibility ? 'Hide' : 'Show' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.student-listings.delete', $listing->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this listing?')">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">No listings found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
