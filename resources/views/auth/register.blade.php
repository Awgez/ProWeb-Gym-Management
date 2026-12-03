<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ 'Daftar' }} | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/gym.css') }}">
</head>
<body style="margin:0">
<div class="auth">
    <aside class="auth-side">
        <div class="auth-brand"><span class="mark"></span><span class="word">Gym<span style="color:var(--g-accent)">.</span></span></div>
        <div class="auth-pitch">
            <h2>Train.<br>Book.<br><span>Repeat.</span></h2>
            <p>Kelola keanggotaan, jadwal kelas, dan kunjungan gym dalam satu tempat.</p>
        </div>
        <div class="auth-small">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
    </aside>

    <main class="auth-main">
        <div class="auth-box">
            <h1>Daftar</h1>
            <p class="sub">Buat akun member baru.</p>

            @if ($errors->any())
                <div class="note bad">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('register.process') }}" method="POST">
                @csrf

                <div class="field">
                    <label for="name">Nama lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="username" required>
                </div>

                <div class="field">
                    <label for="phone">No. telepon <span style="font-weight:400;color:var(--g-muted)">(opsional)</span></label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}">
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter"
                           autocomplete="new-password" required>
                </div>

                <div class="field">
                    <label for="password_confirmation">Konfirmasi password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           autocomplete="new-password" required>
                </div>

                <button type="submit">Daftar</button>
            </form>

            <div class="switch">
                Sudah punya akun? <a href="{{ route('login') }}">Login</a>
            </div>
        </div>
    </main>
</div>
</body>
</html>
