@extends('layouts.master')

@section('content')
<div class="container-fluid py-3">

    <!-- Top Navigation & Title (Matches Reference Screenshot) -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h2 class="fw-normal mb-0" style="color: #1e293b; font-size: 1.85rem; letter-spacing: -0.01em;">
            Add user to {{ $user->name }} referrals list
        </h2>

        <a href="{{ route('admin.users.show', $user->id) }}"
           class="btn btn-primary px-3 py-1 fw-medium d-inline-flex align-items-center gap-1"
           style="background-color: #2563eb; border-color: #2563eb; border-radius: 4px; font-size: 13.5px;">
            <i class="ti ti-arrow-left"></i>
            <span>back</span>
        </a>
    </div>

    <!-- Referral Assignment Card -->
    <div class="card border-0 shadow-sm" style="border-radius: 8px; background: #ffffff; max-width: 860px;">
        <div class="card-body p-4 p-md-5">
            <form action="{{ route('admin.users.store-referral', $user->id) }}" method="POST">
                @csrf

                <!-- Select User Field -->
                <div class="mb-3">
                    <label class="form-label fw-medium text-dark mb-2" style="font-size: 14.5px;">
                        Select User
                    </label>

                    @if($availableUsers->isNotEmpty())
                        <select name="referred_user_id" id="referralUserSelect" class="form-select"
                                style="border: 1px solid #ced4da; border-radius: 4px; padding: 10px 14px; font-size: 14px;" required>
                            @foreach($availableUsers as $index => $u)
                                <option value="{{ $u->id }}" data-name="{{ $u->name }}" {{ $index === 0 ? 'selected' : '' }}>
                                    {{ $u->name }}
                                </option>
                            @endforeach
                        </select>

                        <!-- Helper Text & Dynamic Badge Row -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                            <span class="text-muted" style="font-size: 13px;">
                                This indicates that the selected user was referred by {{ $user->name }}
                            </span>
                            <span id="selectedUserBadge" class="badge"
                                  style="background-color: #e2e8f0; color: #334155; font-size: 12.5px; font-weight: 500; padding: 6px 14px; border-radius: 4px;">
                                {{ $availableUsers->first()->name }}
                            </span>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-4 pt-2">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-medium text-white"
                                    style="background-color: #2563eb; border-color: #2563eb; border-radius: 4px; font-size: 14px;">
                                Save Referral
                            </button>
                        </div>
                    @else
                        <div class="alert alert-info mb-0" style="font-size: 14px;">
                            No other users are currently available to be added as referrals.
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('referralUserSelect');
    const badge = document.getElementById('selectedUserBadge');
    if (select && badge) {
        select.addEventListener('change', function () {
            const selectedOption = select.options[select.selectedIndex];
            badge.textContent = selectedOption.getAttribute('data-name') || selectedOption.text;
        });
    }
});
</script>
@endsection

