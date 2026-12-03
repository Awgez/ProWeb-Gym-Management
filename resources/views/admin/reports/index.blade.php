@extends('layouts.app')

@section('title', 'Laporan & Statistik')
@section('page-title', 'Laporan & Statistik')

@section('breadcrumb')
    <li class="breadcrumb-item active">Laporan</li>
@endsection

@section('content')
@include('partials.flash')

{{-- Filter periode --}}
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Dari</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sampai</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control @error('to') is-invalid @enderror">
                @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2"><button class="btn btn-secondary w-100">Terapkan</button></div>
            <div class="col-md-4 text-md-end">
                <span class="text-muted small me-1">Cepat:</span>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.index', ['from' => today()->subDays(6)->toDateString(), 'to' => today()->toDateString()]) }}">7 hari</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.index', ['from' => today()->subDays(29)->toDateString(), 'to' => today()->toDateString()]) }}">30 hari</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.index', ['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()]) }}">Bulan ini</a>
            </div>
        </form>
    </div>
</div>

{{-- Ringkasan --}}
@php
    $cards = [
        ['Pendapatan', 'Rp ' . number_format($summary['revenue'], 0, ',', '.'), 'bi-cash-stack'],
        ['Transaksi Lunas', $summary['transactions'], 'bi-receipt'],
        ['Total Kunjungan', $summary['visits'], 'bi-door-open'],
        ['Member Berkunjung', $summary['unique_visitors'], 'bi-people'],
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach($cards as [$label, $value, $icon])
        <div class="col-6 col-lg-3">
            <div class="stat">
                <div class="label"><span>{{ $label }}</span><i class="bi {{ $icon }}"></i></div>
                <div class="num" style="{{ strlen((string) $value) > 9 ? 'font-size:1.7rem' : '' }}">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>

@include('partials.stats-panels')

{{-- Simpan laporan --}}
<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Laporan Tersimpan</h3>
        <form action="{{ route('reports.purge') }}" method="POST" onsubmit="return confirm('Hapus semua laporan yang kedaluwarsa?')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-trash me-1"></i>Hapus yang kedaluwarsa</button>
        </form>
    </div>
    <div class="card-body">
        <form action="{{ route('reports.store') }}" method="POST" class="row g-2 mb-4">
            @csrf
            <input type="hidden" name="from" value="{{ $from->toDateString() }}">
            <input type="hidden" name="to" value="{{ $to->toDateString() }}">
            <div class="col-md-4">
                <select name="type" class="form-select">
                    <option value="revenue">Laporan Pendapatan</option>
                    <option value="visits">Laporan Kunjungan</option>
                </select>
            </div>
            <div class="col-md-5 d-flex align-items-center text-muted small">
                Periode {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-save me-1"></i>Simpan Laporan</button></div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Jenis</th><th>Periode</th><th>Dibuat</th><th>Kedaluwarsa</th><th width="110">Aksi</th></tr></thead>
                <tbody>
                    @forelse($reports as $r)
                        <tr>
                            <td>{{ $r->type_label }}</td>
                            <td>{{ $r->period_start->translatedFormat('d M Y') }} – {{ $r->period_end->translatedFormat('d M Y') }}</td>
                            <td>{{ $r->created_at->translatedFormat('d M Y') }}<div class="small text-muted">{{ $r->creator?->name }}</div></td>
                            <td>
                                {{ $r->expires_at->translatedFormat('d M Y') }}
                                @if($r->isExpired()) <span class="badge text-bg-danger">Kedaluwarsa</span> @endif
                            </td>
                            <td>
                                <a href="{{ route('reports.show', $r) }}" class="btn btn-sm btn-info" title="Lihat"><i class="bi bi-eye"></i></a>
                                <form action="{{ route('reports.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus laporan ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada laporan tersimpan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
