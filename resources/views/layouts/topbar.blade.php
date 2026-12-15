@php
    $allBranchesForTopbar = \App\Models\Branch::query()->orderByDesc('is_main')->orderBy('name')->get();
    $selectedBranchIdInSession = session('admin_selected_branch_id');
    $currentAdminUser = auth('admin')->user();
@endphp
<header class="topbar border-bottom bg-white">
    <div class="with-vertical">
        <nav class="navbar navbar-expand-lg p-0">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item nav-icon-hover-bg rounded-circle ms-n2">
                    <a class="nav-link sidebartoggler" id="headerCollapse" href="javascript:void(0)">
                        <i class="ti ti-menu-2"></i>
                    </a>
                </li>
                <!-- Global Branch Switcher -->
                <li class="nav-item ms-2">
                    <form action="{{ route('admin.switch-branch') }}" method="POST" class="d-flex align-items-center gap-2">
                        @csrf
                        <span class="badge bg-primary-subtle text-primary px-2 py-1 d-none d-md-inline-flex align-items-center gap-1">
                            <i class="ti ti-building-community"></i> Campus Scope:
                        </span>
                        <select name="branch_id" class="form-select form-select-sm fw-semibold" style="min-width: 210px;" onchange="this.form.submit()">
                            <option value="all" {{ empty($selectedBranchIdInSession) ? 'selected' : '' }}>
                                🌍 All Campuses (Super Admin)
                            </option>
                            @foreach ($allBranchesForTopbar as $b)
                                <option value="{{ $b->id }}" {{ $selectedBranchIdInSession === $b->id ? 'selected' : '' }}>
                                    🏫 {{ $b->name }} ({{ strtoupper($b->code) }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                </li>
            </ul>

            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <div class="d-flex align-items-center justify-content-between">
                    <ul class="navbar-nav flex-row ms-auto align-items-center justify-content-center gap-2">
                        <li class="nav-item d-none d-md-block">
                            <a href="{{ route('admin.payment-gateways.index') }}" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                                <i class="ti ti-credit-card"></i> Payment Gateways
                            </a>
                        </li>
                        <li class="nav-item nav-icon-hover-bg rounded-circle">
                            <a class="nav-link moon dark-layout" href="javascript:void(0)">
                                <i class="ti ti-moon moon"></i>
                            </a>
                            <a class="nav-link sun light-layout" href="javascript:void(0)">
                                <i class="ti ti-sun sun"></i>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link pe-0" href="{{ route('admin.profile-page') }}">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-profile-img">
                                        <img src="/assets/images/profile/user-1.jpg" class="rounded-circle" width="35" height="35" alt="Admin">
                                    </div>
                                    <div class="d-none d-lg-block text-start">
                                        <div class="fw-semibold fs-2 text-dark lh-1">{{ $currentAdminUser?->name ?? 'Super Admin' }}</div>
                                        <small class="text-muted" style="font-size: 11px;">{{ $currentAdminUser?->email }}</small>
                                    </div>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </div>
</header>
