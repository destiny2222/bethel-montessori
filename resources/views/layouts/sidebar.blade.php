<aside class="left-sidebar with-vertical">
    <div>
        <div class="brand-logo d-flex align-items-center justify-content-between">
            <a href="{{ route('admin.home') }}" class="text-nowrap logo-img d-flex align-items-center gap-2 text-decoration-none">
                <img src="{{ asset('images/logo/logo.png') }}" class="dark-logo" style="width: 45%;" alt="Logo" onerror="this.style.display='none'">
                <span class="fw-bold fs-5 text-primary">Dexnovate SMS</span>
            </a>
            <a href="javascript:void(0)" class="sidebartoggler ms-auto text-decoration-none fs-5 d-block d-xl-none">
                <i class="ti ti-x"></i>
            </a>
        </div>

        <nav class="sidebar-nav scroll-sidebar" data-simplebar="">
            <ul id="sidebarnav">
                <!-- 1. Overview -->
                <li class="nav-small-cap">
                    <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                    <span class="hide-menu">Super Admin</span>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.home') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.home') }}">
                        <span><i class="ti ti-chart-bar"></i></span>
                        <span class="hide-menu">Dashboard Overview</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.branches.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.branches.index') }}">
                        <span><i class="ti ti-building-community"></i></span>
                        <span class="hide-menu">Branches / Campuses</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.user-management') || request()->routeIs('admin.users.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.user-management') }}">
                        <span><i class="ti ti-users-group"></i></span>
                        <span class="hide-menu">Users & Role Access</span>
                    </a>
                </li>

                <!-- 2. Admissions & People -->
                <li class="nav-small-cap mt-3">
                    <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                    <span class="hide-menu">Admissions & People</span>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.programs.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.programs.index') }}">
                        <span><i class="ti ti-category"></i></span>
                        <span class="hide-menu">Admission Programs</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.enrollments.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.enrollments.index') }}">
                        <span><i class="ti ti-file"></i></span>
                        <span class="hide-menu">Online Enrollments</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.students.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.students.index') }}">
                        <span><i class="ti ti-school"></i></span>
                        <span class="hide-menu">Students Directory</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.guardians.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.guardians.index') }}">
                        <span><i class="ti ti-friends"></i></span>
                        <span class="hide-menu">Parents / Guardians</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.staff.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.staff.index') }}">
                        <span><i class="ti ti-briefcase"></i></span>
                        <span class="hide-menu">Staff Directory</span>
                    </a>
                </li>

                <!-- 3. Academics & Exams -->
                <li class="nav-small-cap mt-3">
                    <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                    <span class="hide-menu">Academics & Exams</span>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.academics.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.academics.index') }}">
                        <span><i class="ti ti-books"></i></span>
                        <span class="hide-menu">Academic Structure</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.attendance.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.attendance.index') }}">
                        <span><i class="ti ti-calendar-check"></i></span>
                        <span class="hide-menu">Attendance</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.examinations.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.examinations.index') }}">
                        <span><i class="ti ti-certificate"></i></span>
                        <span class="hide-menu">Examinations & Marks</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.certificates.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.certificates.index') }}">
                        <span><i class="ti ti-id-badge-2"></i></span>
                        <span class="hide-menu">Certificates & ID Cards</span>
                    </a>
                </li>

                <!-- 4. Finance & Payment Gateways -->
                <li class="nav-small-cap mt-3">
                    <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                    <span class="hide-menu">Finance & Gateways</span>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.fees.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.fees.index') }}">
                        <span><i class="ti ti-receipt-2"></i></span>
                        <span class="hide-menu">Fees & Invoices</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.payment-gateways.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.payment-gateways.index') }}">
                        <span><i class="ti ti-credit-card"></i></span>
                        <span class="hide-menu">Payment Gateways</span>
                    </a>
                </li>

                <!-- 5. System & Audit -->
                <li class="nav-small-cap mt-3">
                    <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                    <span class="hide-menu">System & Security</span>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.settings.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.settings.index') }}">
                        <span><i class="ti ti-settings"></i></span>
                        <span class="hide-menu">Settings & Holidays</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.audit-logs.*') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.audit-logs.index') }}">
                        <span><i class="ti ti-shield-lock"></i></span>
                        <span class="hide-menu">Audit Trail</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a class="{{ request()->routeIs('admin.profile-page') ? 'sidebar-link active' : 'sidebar-link' }}"
                        href="{{ route('admin.profile-page') }}">
                        <span><i class="ti ti-user-shield"></i></span>
                        <span class="hide-menu">My Profile</span>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="fixed-profile p-3 mx-4 mb-2 bg-secondary-subtle rounded mt-3">
            <div class="hstack gap-3">
                <div class="john-img">
                    <img src="/assets/images/profile/user-1.jpg" class="rounded-circle" width="40" height="40" alt="Admin">
                </div>
                <div class="john-title">
                    <h6 class="mb-0 fs-3 fw-semibold">{{ auth('admin')->user()?->name ?? 'Super Admin' }}</h6>
                    <span class="fs-2 text-muted">Super Admin</span>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST" class="ms-auto">
                    @csrf
                    <button type="submit" class="border-0 bg-transparent text-primary" title="Logout">
                        <i class="ti ti-power fs-6"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>
