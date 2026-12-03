@extends('layouts.app')

@section('title', 'Keanggotaan Saya')
@section('page-title', 'Keanggotaan Saya')

@section('breadcrumb')
    <li class="breadcrumb-item active">Keanggotaan</li>
@endsection

@section('content')
@include('partials.flash')

<div class="card mb-3">
    <div class="card-body">
        @if($current)
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <div class="text-muted small text-uppercase fw-semibold">Keanggotaan saat ini</div>
                    <h4 class="mb-1">{{ $current->package->name }}</h4>
                    <span class="badge text-bg-{{ $current->status_color }}">{{ $current->status_label }}</span>
                </div>
                @if($current->end_date)
                    <div class="text-md-end">
                        <div class="text-muted small text-uppercase fw-semibold">Berlaku</div>
                        {{ $current->start_date->translatedFormat('d M Y') }} – {{ $current->end_date->translatedFormat('d M Y') }}
                        @if($current->display_status === 'expiring')
                            <div class="text-danger small">Sisa {{ today()->diffInDays($current->end_date) }} hari</div>
                        @endif
                    </div>
                @endif
            </div>
            @if(in_array($current->display_status, ['expiring', 'expired']))
                <a href="{{ route('member.packages.index') }}" class="btn btn-primary btn-sm mt-3">Perpanjang / Beli Paket</a>
            @endif
        @else
            <p class="mb-2">Kamu belum punya keanggotaan.</p>
            <a href="{{ route('member.packages.index') }}" class="btn btn-primary btn-sm">Lihat Paket</a>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Riwayat Keanggotaan</h3></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Paket</th><th>Mulai</th><th>Berakhir</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($memberships as $m)
                        <tr>
                            <td>{{ $m->package->name }}</td>
                            <td>{{ $m->start_date?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td>{{ $m->end_date?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td><span class="badge text-bg-{{ $m->status_color }}">{{ $m->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $memberships->links() }}</div>
    </div>
</div>
@endsection
