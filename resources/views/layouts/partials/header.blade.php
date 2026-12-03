<header class="topbar">
    <button type="button" class="side-toggle" data-side-toggle aria-label="Menu">
        <i class="bi bi-list"></i>
    </button>

    <div class="ms-auto dropdown">
        <button type="button" class="user-btn" data-bs-toggle="dropdown" aria-expanded="false">
            <x-avatar :user="auth()->user()" :size="30" />
            <span class="who d-none d-md-block">
                {{ auth()->user()->name }}
                <small>{{ auth()->user()->role }}</small>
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
</header>
