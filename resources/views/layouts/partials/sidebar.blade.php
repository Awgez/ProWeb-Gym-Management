<aside class="side">
    <a href="{{ route('dashboard') }}" class="side-brand">
        <span class="mark"></span><span class="word">Gym<span style="color:var(--g-accent)">.</span></span>
    </a>

    <div class="side-nav">
        <nav>
            <ul class="nav flex-column">

                {{-- DASHBOARD --}}
                <li>
                    <a href="{{ route('dashboard') }}"
                       @class(['side-link', 'active' => request()->routeIs('dashboard', 'admin.dashboard', 'member.dashboard', 'trainer.dashboard')])>
                        <i class="bi bi-speedometer"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                {{-- MENU ADMIN --}}
                @if(auth()->user()->role == 'admin')

                    <li class="side-label">MANAJEMEN</li>

                    <li>
                        <a href="{{ route('users.index') }}"
                           class="side-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <i class="bi bi-people"></i>
                            <span>Pengguna</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('packages.index') }}"
                           class="side-link {{ request()->routeIs('packages.*') ? 'active' : '' }}">
                            <i class="bi bi-card-checklist"></i>
                            <span>Paket Membership</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('memberships.index') }}"
                           class="side-link {{ request()->routeIs('memberships.*') ? 'active' : '' }}">
                            <i class="bi bi-person-vcard"></i>
                            <span>Keanggotaan</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('classes.index') }}"
                           class="side-link {{ request()->routeIs('classes.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar"></i>
                            <span>Kelas & Booking</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('bookings.index') }}"
                        class="side-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-check"></i>
                            <span>Manajemen Booking</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('payments.index') }}"
                           class="side-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                            <i class="bi bi-receipt"></i>
                            <span>Pembayaran</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('checkins.index') }}"
                           class="side-link {{ request()->routeIs('checkins.*') ? 'active' : '' }}">
                            <i class="bi bi-door-open"></i>
                            <span>Check-in</span>
                        </a>
                    </li>

                    <li class="side-label">LAPORAN</li>

                    <li>
                        <a href="{{ route('reports.index') }}"
                           class="side-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart"></i>
                            <span>Laporan & Statistik</span>
                        </a>
                    </li>

                {{-- MENU MEMBER --}}
                @elseif(auth()->user()->role == 'member')

                    <li class="side-label">AKTIVITAS MEMBER</li>

                    <li>
                        <a href="{{ route('member.packages.index') }}"
                           class="side-link {{ request()->routeIs('member.packages.*') ? 'active' : '' }}">
                            <i class="bi bi-card-checklist"></i>
                            <span>Paket Membership</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('member.memberships.index') }}"
                           class="side-link {{ request()->routeIs('member.memberships.*') ? 'active' : '' }}">
                            <i class="bi bi-person-vcard"></i>
                            <span>Keanggotaan Saya</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('payments.index') }}"
                           class="side-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                            <i class="bi bi-receipt"></i>
                            <span>Pembayaran</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('member.classes.index') }}"
                           class="side-link {{ request()->routeIs('member.classes.*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-check"></i>
                            <span>Booking Kelas</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('member.bookings.history') }}"
                        class="side-link {{ request()->routeIs('member.bookings.history') ? 'active' : '' }}">
                            <i class="bi bi-clock-history"></i>
                            <span>Riwayat Booking</span>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('profile.edit') }}"
                           class="side-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person"></i>
                            <span>Profil Saya</span>
                        </a>
                    </li>

                {{-- MENU TRAINER --}}
                @elseif(auth()->user()->role == 'trainer')

                    <li class="side-label">AKTIVITAS TRAINER</li>

                    <li>
                        <a href="#" class="side-link">
                            <i class="bi bi-calendar-event"></i>
                            <span>Jadwal Kelas</span>
                        </a>
                    </li>

                @endif

            </ul>
        </nav>
    </div>
</aside>
