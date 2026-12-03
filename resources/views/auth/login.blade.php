<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ 'Login' }} | {{ config('app.name') }}</title>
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
            <h1>Masuk</h1>
            <p class="sub">Login untuk mengakses akun kamu.</p>

            @if (session('success'))
                <div class="note ok">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="note bad">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('login.process') }}" method="POST">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="username" required autofocus>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           autocomplete="current-password" required>
                </div>

                <button type="submit">Login</button>
            </form>

            <div class="switch">
                Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai member</a>
            </div>
        </div>
    </main>
</div>
</body>
</html>
