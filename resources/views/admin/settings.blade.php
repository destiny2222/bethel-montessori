@extends('layouts.master')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold py-3 mb-4"><span class="text-muted fw-light">Dashboard /</span> Site Settings</h4>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center bg-transparent border-bottom py-3">
                    <h5 class="mb-0 fw-semibold text-dark">Website Availability & Mode Control</h5>
                    <span class="badge bg-primary">System Config</span>
                </div>
                <div class="card-body pt-4">
                    <form method="POST" action="{{ route('admin.settings.update') }}">
                        @csrf
                        <div class="row">
                            <!-- Site Mode Selection -->
                            <div class="col-md-6 mb-4">
                                <label for="site_mode" class="form-label fw-semibold">Select Site Mode</label>
                                <select name="site_mode" id="site_mode" class="form-select form-select-lg border-2">
                                    <option value="live" {{ $settings['site_mode'] == 'live' ? 'selected' : '' }}>🟢 Live & Fully Operational</option>
                                    <option value="maintenance" {{ $settings['site_mode'] == 'maintenance' ? 'selected' : '' }}>🟠 Under Maintenance Mode</option>
                                    <option value="coming_soon" {{ $settings['site_mode'] == 'coming_soon' ? 'selected' : '' }}>🔵 Coming Soon (Countdown)</option>
                                </select>
                                <div class="form-text mt-2 text-muted">
                                    Toggle the site's visibility status. Administrators who are logged in will bypass this restriction to preview the site.
                                </div>
                            </div>

                            <!-- Countdown Config -->
                            <div class="col-md-6 mb-4" id="coming_soon_date_wrapper">
                                <label for="coming_soon_date" class="form-label fw-semibold">Coming Soon Target Date</label>
                                <input type="text" name="coming_soon_date" id="coming_soon_date" class="form-control form-control-lg" value="{{ $settings['coming_soon_date'] }}" placeholder="MM/DD/YYYY HH:MM:SS">
                                <div class="form-text mt-2 text-muted">
                                    Define the release date target (e.g. <code>12/25/2026 00:00:00</code>) for the countdown timer.
                                </div>
                            </div>
                        </div>

                        <hr class="my-4" />

                        <!-- Coming Soon Configuration -->
                        <div id="coming_soon_section" class="mb-4">
                            <h5 class="fw-semibold text-primary mb-3"><i class="ti ti-clock"></i> Coming Soon Settings</h5>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="coming_soon_title" class="form-label fw-semibold">Coming Soon Main Title</label>
                                    <input type="text" name="coming_soon_title" id="coming_soon_title" class="form-control" value="{{ $settings['coming_soon_title'] }}">
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="coming_soon_text" class="form-label fw-semibold">Coming Soon Supporting Text</label>
                                    <textarea name="coming_soon_text" id="coming_soon_text" rows="3" class="form-control">{{ $settings['coming_soon_text'] }}</textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Maintenance Configuration -->
                        <div id="maintenance_section" class="mb-4">
                            <h5 class="fw-semibold text-warning mb-3"><i class="ti ti-tool"></i> Under Maintenance Settings</h5>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="maintenance_title" class="form-label fw-semibold">Maintenance Page Title</label>
                                    <input type="text" name="maintenance_title" id="maintenance_title" class="form-control" value="{{ $settings['maintenance_title'] }}">
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="maintenance_text" class="form-label fw-semibold">Maintenance Supporting Text</label>
                                    <textarea name="maintenance_text" id="maintenance_text" rows="3" class="form-control">{{ $settings['maintenance_text'] }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-2 border-top">
                            <button type="submit" class="btn btn-primary btn-lg px-5">Save Configuration</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const siteModeSelect = document.getElementById('site_mode');
        const csDateWrapper = document.getElementById('coming_soon_date_wrapper');
        const csSection = document.getElementById('coming_soon_section');
        const maintSection = document.getElementById('maintenance_section');

        function toggleSections() {
            const mode = siteModeSelect.value;
            if (mode === 'live') {
                csDateWrapper.style.display = 'none';
                csSection.style.display = 'none';
                maintSection.style.display = 'none';
            } else if (mode === 'maintenance') {
                csDateWrapper.style.display = 'none';
                csSection.style.display = 'none';
                maintSection.style.display = 'block';
            } else if (mode === 'coming_soon') {
                csDateWrapper.style.display = 'block';
                csSection.style.display = 'block';
                maintSection.style.display = 'none';
            }
        }

        siteModeSelect.addEventListener('change', toggleSections);
        toggleSections(); // run on page load
    });
</script>
@endsection
