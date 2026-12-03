<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/gym.css') }}">
    @stack('styles')
</head>
<body>
<div class="page">

    @include('layouts.partials.navbar')

    <div class="wrap page-head">
        <h1>@yield('page-title')</h1>
        <ol class="crumbs">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            @yield('breadcrumb')
        </ol>
    </div>

    <main class="wrap content">
        @yield('content')
    </main>

    @include('layouts.partials.footer')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('[data-nav-toggle]').forEach(function (el) {
        el.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
    });
</script>
@stack('scripts')
</body>
</html>
