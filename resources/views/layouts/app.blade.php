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
<div class="shell">

    @include('layouts.partials.sidebar')
    <div class="side-backdrop" data-side-close></div>

    <div class="main">
        @include('layouts.partials.header')

        <div class="page-head">
            <h1>@yield('page-title')</h1>
            <ol class="crumbs">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
                @yield('breadcrumb')
            </ol>
        </div>

        <div class="content">
            @yield('content')
        </div>

        @include('layouts.partials.footer')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('[data-side-toggle]').forEach(function (el) {
        el.addEventListener('click', function () { document.body.classList.toggle('side-open'); });
    });
    document.querySelectorAll('[data-side-close]').forEach(function (el) {
        el.addEventListener('click', function () { document.body.classList.remove('side-open'); });
    });
</script>
@stack('scripts')
</body>
</html>
