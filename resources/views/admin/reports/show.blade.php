@extends('layouts.app')

@section('title', 'Laporan ' . $report->type_label)
@section('page-title', 'Laporan ' . $report->type_label)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
@php
    $d = $report->data;
    $isRevenue = $report->type === 'revenue';
    $rows = collect($d['daily'])->filter(fn ($r) => $isRevenue ? $r['transactions'] > 0 : $r['visits'] > 0);
@endphp

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">
            {{ $report->period_start->translatedFormat('d M Y') }} – {{ $report->period_end->translatedFormat('d M Y') }}
        </h3>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm no-print"><i class="bi bi-printer me-1"></i>Cetak</button>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-4">
            @if($isRevenue)
                <div class="col-sm-6"><div class="stat"><div class="label">Total Pendapatan</div><div class="num">Rp {{ number_format($d['summary']['revenue'], 0, ',', '.') }}</div></div></div>
                <div class="col-sm-6"><div class="stat"><div class="label">Transaksi Lunas</div><div class="num">{{ $d['summary']['transactions'] }}</div></div></div>
            @else
                <div class="col-sm-6"><div class="stat"><div class="label">Total Kunjungan</div><div class="num">{{ $d['summary']['visits'] }}</div></div></div>
                <div class="col-sm-6"><div class="stat"><div class="label">Member Berkunjung</div><div class="num">{{ $d['summary']['unique_visitors'] }}</div></div></div>
            @endif
        </div>

        <h5 class="mb-2">Rincian per Hari</h5>
        <div class="table-responsive mb-4">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        @if($isRevenue) <th class="text-end">Transaksi</th><th class="text-end">Pendapatan</th>
                        @else <th class="text-end">Kunjungan</th> @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($r['date'])->translatedFormat('d M Y') }}</td>
                            @if($isRevenue)
                                <td class="text-end">{{ $r['transactions'] }}</td>
                                <td class="text-end">Rp {{ number_format($r['revenue'], 0, ',', '.') }}</td>
                            @else
                                <td class="text-end">{{ $r['visits'] }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada data pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($isRevenue)
            <h5 class="mb-2">Paket Terlaris</h5>
            <table class="table">
                <thead><tr><th>Paket</th><th class="text-end">Terjual</th><th class="text-end">Pendapatan</th></tr></thead>
                <tbody>
                    @forelse($d['top_packages'] as $p)
                        <tr><td>{{ $p['name'] }}</td><td class="text-end">{{ $p['total'] }}</td><td class="text-end">Rp {{ number_format($p['revenue'], 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-muted text-center">-</td></tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <h5 class="mb-2">Kelas Terpopuler</h5>
            <table class="table">
                <thead><tr><th>Kelas</th><th class="text-end">Booking</th></tr></thead>
                <tbody>
                    @forelse($d['popular_classes'] as $c)
                        <tr><td>{{ $c['name'] }}</td><td class="text-end">{{ $c['total'] }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-muted text-center">-</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <div class="text-muted small mt-3">Dibuat {{ $report->created_at->translatedFormat('d M Y H:i') }} oleh {{ $report->creator?->name ?? '-' }}</div>
    </div>
</div>
@endsection
