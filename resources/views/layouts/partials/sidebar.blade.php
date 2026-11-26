<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <img src="{{ asset('adminlte/img/AdminLTELogo.png') }}" alt="Logo"
                 class="brand-image opacity-75 shadow">
            <span class="brand-text fw-light">{{ config('app.name') }}</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview"
                data-accordion="false" role="menu">

                {{-- DASHBOARD --}}
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}"
                       @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                        <i class="nav-icon bi bi-speedometer"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                {{-- MENU ADMIN --}}
                @if(auth()->user()->role == 'admin')

                    <li class="nav-header">MANAJEMEN</li>

                    <li class="nav-item">
                        <a href="{{ route('users.index') }}"
                           class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-people"></i>
                            <p>Pengguna</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon bi bi-card-checklist"></i>
                            <p>Paket & Membership</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('classes.index') }}"
                           class="nav-link {{ request()->routeIs('classes.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-calendar"></i>
                            <p>Kelas & Booking</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('bookings.index') }}"
                        class="nav-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-calendar-check"></i>
                            <p>Manajemen Booking</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon bi bi-receipt"></i>
                            <p>Pembayaran</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon bi bi-door-open"></i>
                            <p>Check-in</p>
                        </a>
                    </li>

                    <li class="nav-header">LAPORAN</li>

                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon bi bi-bar-chart"></i>
                            <p>Laporan & Statistik</p>
                        </a>
                    </li>

                {{-- MENU MEMBER --}}
                @elseif(auth()->user()->role == 'member')

                    <li class="nav-header">AKTIVITAS MEMBER</li>

                    <li class="nav-item">
                        <a href="{{ route('member.classes.index') }}"
                           class="nav-link {{ request()->routeIs('member.classes.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-calendar-check"></i>
                            <p>Booking Kelas</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('member.bookings.history') }}"
                        class="nav-link {{ request()->routeIs('member.bookings.history') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-clock-history"></i>
                            <p>Riwayat Booking</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('profile.edit') }}"
                           class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-person"></i>
                            <p>Profil Saya</p>
                        </a>
                    </li>

                {{-- MENU TRAINER --}}
                @elseif(auth()->user()->role == 'trainer')

                    <li class="nav-header">AKTIVITAS TRAINER</li>

                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon bi bi-calendar-event"></i>
                            <p>Jadwal Kelas</p>
                        </a>
                    </li>

                @endif

            </ul>
        </nav>
    </div>
</aside>
