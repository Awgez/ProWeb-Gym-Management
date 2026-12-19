@php
    $user = auth()->user();

    // Menu per role. Tambah menu baru cukup di array ini.
    // ['label', 'route', [pola route aktif]]  atau  ['label', children: [[label, route, pola, ikon]]]
    $menu = match ($user->role) {
        'admin' => [
            ['Dashboard', 'dashboard', ['dashboard', 'admin.dashboard']],
            ['Member', null, [], [
                ['Pengguna', 'users.index', ['users.*'], 'bi-people'],
                ['Keanggotaan', 'memberships.index', ['memberships.*'], 'bi-person-vcard'],
                ['Paket Membership', 'packages.index', ['packages.*'], 'bi-card-checklist'],
            ]],
            ['Kelas', null, [], [
                ['Kelas & Booking', 'classes.index', ['classes.*'], 'bi-calendar'],
                ['Manajemen Booking', 'bookings.index', ['bookings.*'], 'bi-calendar-check'],
            ]],
            ['Pembayaran', 'payments.index', ['payments.*']],
            ['Check-in', 'checkins.index', ['checkins.*']],
            ['Laporan', 'reports.index', ['reports.*']],
        ],
        'member' => [
            ['Dashboard', 'dashboard', ['dashboard', 'member.dashboard']],
            ['Paket', 'member.packages.index', ['member.packages.*']],
            ['Keanggotaan', 'member.memberships.index', ['member.memberships.*']],
            ['Pembayaran', 'payments.index', ['payments.*']],
            ['Check-in', 'member.checkin.index', ['member.checkin.*']],
            ['Kelas', null, [], [
                ['Booking Kelas', 'member.classes.index', ['member.classes.*'], 'bi-calendar-check'],
                ['Riwayat Booking', 'member.bookings.history', ['member.bookings.history'], 'bi-clock-history'],
            ]],
        ],
        default => [
            ['Dashboard', 'dashboard', ['dashboard', 'trainer.dashboard']],
        ],
    };
@endphp

<header class="topnav">
    <div class="wrap topnav-in">
        <a href="{{ route('dashboard') }}" class="brand">Gym</a>

        <nav class="topnav-menu">
            <ul>
                @foreach($menu as $item)
                    @if(isset($item[3]))
                        @php $open = collect($item[3])->contains(fn ($c) => request()->routeIs(...$c[2])); @endphp
                        <li class="dropdown">
                            <button type="button" class="nl dropdown-toggle {{ $open ? 'active' : '' }}" data-bs-toggle="dropdown" aria-expanded="false">
                                {{ $item[0] }}
                            </button>
                            <ul class="dropdown-menu">
                                @foreach($item[3] as $c)
                                    <li>
                                        <a href="{{ route($c[1]) }}" class="dropdown-item {{ request()->routeIs(...$c[2]) ? 'active' : '' }}">
                                            <i class="bi {{ $c[3] }} me-2"></i>{{ $c[0] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li>
                            <a href="{{ route($item[1]) }}" class="nl {{ request()->routeIs(...$item[2]) ? 'active' : '' }}">{{ $item[0] }}</a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <div class="dropdown user">
            <button type="button" class="user-btn" data-bs-toggle="dropdown" aria-expanded="false">
                <x-avatar :user="$user" :size="32" />
                <span class="who d-none d-md-block">
                    {{ $user->name }}
                    <small>{{ $user->role }}</small>
                </span>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                        <i class="bi bi-person me-2"></i>Profil
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <i class="bi bi-box-arrow-right me-2"></i>Keluar
                        </button>
                    </form>
                </li>
            </ul>
        </div>

        <button type="button" class="nav-toggle" data-nav-toggle aria-label="Menu"><i class="bi bi-list"></i></button>
    </div>
</header>
