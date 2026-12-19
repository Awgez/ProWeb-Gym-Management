@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')
    @include('partials.flash')

    @if(auth()->user()->isAdmin())
        @php
            $cards = [
                ['Member Aktif', $tiles['active_members'], 'bi-people-fill'],
                ['Kelas Minggu Ini', $tiles['classes_this_week'], 'bi-calendar-event'],
                ['Check-in Hari Ini', $tiles['checkins_today'], 'bi-door-open'],
                ['Pembayaran Pending', $tiles['pending_payments'], 'bi-receipt'],
            ];
        @endphp

        <div class="row g-3 mb-3">
            @foreach($cards as [$label, $value, $icon])
                <div class="col-6 col-lg-3">
                    <div class="stat">
                        <div class="label"><span>{{ $label }}</span><i class="bi {{ $icon }}"></i></div>
                        <div class="num">{{ $value }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-muted small mb-2">Data 30 hari terakhir</div>
        @include('partials.stats-panels')

    @elseif(auth()->user()->role === 'member')
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Keanggotaan Saya</h3></div>
                    <div class="card-body">
                        @if($current)
                            <h4 class="mb-1">{{ $current->package->name }}</h4>
                            <span class="badge text-bg-{{ $current->status_color }}">{{ $current->status_label }}</span>
                            @if($current->end_date)
                                <p class="mt-3 mb-0">Berlaku {{ $current->start_date->translatedFormat('d M Y') }} – {{ $current->end_date->translatedFormat('d M Y') }}
                                    @if($current->display_status === 'expiring')
                                        <span class="text-danger">(sisa {{ today()->diffInDays($current->end_date) }} hari)</span>
                                    @endif
                                </p>
                            @endif
                        @else
                            <p class="text-muted">Kamu belum punya keanggotaan.</p>
                            <a href="{{ route('member.packages.index') }}" class="btn btn-primary btn-sm">Lihat Paket</a>
                        @endif

                        @if($openPayments)
                            <div class="alert alert-info mt-3 mb-0 py-2 small">
                                Ada {{ $openPayments }} pembayaran yang belum selesai.
                                <a href="{{ route('payments.index') }}">Lihat</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Menu Cepat</h3></div>
                    <div class="card-body d-grid gap-2">
                        <a href="{{ route('member.classes.index') }}" class="btn btn-primary"><i class="bi bi-calendar-check me-1"></i>Booking Kelas</a>
                        <a href="{{ route('member.checkin.index') }}" class="btn btn-primary"><i class="bi bi-door-open me-1"></i>Check-in</a>
                        <a href="{{ route('member.packages.index') }}" class="btn btn-outline-secondary"><i class="bi bi-card-checklist me-1"></i>Paket Membership</a>
                        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-receipt me-1"></i>Pembayaran</a>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header"><h3 class="card-title">Halo, {{ auth()->user()->name }}</h3></div>
            <div class="card-body"><p class="text-muted mb-0">Selamat datang di {{ config('app.name') }}.</p></div>
        </div>
    @endif
@endsection
