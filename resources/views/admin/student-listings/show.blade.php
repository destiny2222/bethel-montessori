@extends('layouts.master')
@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card w-100 position-relative overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Listing Details - {{ $listing->headline }}</h4>
                    <div class="d-flex gap-2">
                        @if($listing->visibility)
                            <span class="badge bg-success-subtle text-success">Visible</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">Hidden</span>
                        @endif
                        @if($listing->is_rented)
                            <span class="badge bg-info-subtle text-info">Rented</span>
                        @else
                            <span class="badge bg-success-subtle text-success">Available</span>
                        @endif
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Budget</label>
                            <h6 class="fw-semibold">₦{{ number_format($listing->budget) }}</h6>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Rental Period</label>
                            <h6 class="fw-semibold">{{ ucfirst($listing->rental_period) }}</h6>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">School</label>
                            <h6 class="fw-semibold">{{ $listing->school }}</h6>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Move-in Date</label>
                            <h6 class="fw-semibold">{{ $listing->move_in_date ? $listing->move_in_date->format('M d, Y') : 'Not specified' }}</h6>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Gender Preference</label>
                            <h6 class="fw-semibold">{{ ucfirst($listing->gender_preference) }}</h6>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label text-muted">Address</label>
                            <h6 class="fw-semibold">{{ $listing->address }}</h6>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label text-muted">Description</label>
                            <p class="mb-0">{{ $listing->description }}</p>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="card-title fw-semibold mb-3">Amenities</h5>
                        <div class="d-flex flex-wrap gap-2">
                            @if($listing->amenities && count($listing->amenities) > 0)
                                @foreach($listing->amenities as $amenity => $value)
                                    @if(is_numeric($amenity))
                                        <span class="badge bg-light text-dark border">{{ $value }}</span>
                                    @elseif($value)
                                        <span class="badge bg-light text-dark border">{{ ucwords(str_replace('_', ' ', $amenity)) }}</span>
                                    @endif
                                @endforeach
                            @else
                                <span class="text-muted">No amenities listed.</span>
                            @endif
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="card-title fw-semibold mb-3">Images</h5>
                        <div class="row g-3">
                            @if($listing->image_url)
                                <div class="col-md-4">
                                    <img src="{{ $listing->image_url }}" class="img-fluid rounded border" alt="Main Image">
                                    <small class="text-muted d-block text-center mt-1">Main Image</small>
                                </div>
                            @endif
                            @foreach($listing->images as $image)
                                <div class="col-md-4">
                                    <img src="{{ $image->image_url }}" class="img-fluid rounded border" alt="Listing Image">
                                </div>
                            @endforeach
                            @if(!$listing->image_url && $listing->images->isEmpty())
                                <div class="col-12">
                                    <p class="text-muted">No images uploaded.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <form action="{{ route('admin.student-listings.toggle', $listing->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-warning px-4">
                                {{ $listing->visibility ? 'Hide Listing' : 'Show Listing' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.student-listings.delete', $listing->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger px-4" onclick="return confirm('Delete this listing?')">Delete Listing</button>
                        </form>
                        <a href="{{ route('admin.student-listings.index') }}" class="btn btn-light px-4">Back to List</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title fw-semibold mb-4">Student Info</h5>
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center me-3" style="width:50px;height:50px;">
                            {{ strtoupper(substr($listing->user->name, 0, 1)) }}
                        </div>
                        <div>
                            <h6 class="fw-semibold mb-0">{{ $listing->user->name }}</h6>
                            <span class="fs-2 text-muted">{{ $listing->user->email }}</span>
                        </div>
                    </div>
                    <p class="fs-3 mb-1"><strong>Phone:</strong> {{ $listing->user->phone ?? 'N/A' }}</p>
                    <p class="fs-3 mb-1"><strong>Verification Status:</strong> 
                        @if($listing->user->is_verified)
                            <span class="text-success">Verified</span>
                        @else
                            <span class="text-danger">Not Verified</span>
                        @endif
                    </p>
                    <p class="fs-3"><strong>Joined:</strong> {{ $listing->user->created_at->format('M Y') }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
