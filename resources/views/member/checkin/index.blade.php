@extends('layouts.app')

@section('title', 'Check-in')
@section('page-title', 'Check-in')

@section('breadcrumb')
    <li class="breadcrumb-item active">Check-in</li>
@endsection

@push('styles')
<style>
    .qr-frame { display: inline-block; background: #fff; padding: 14px; border-radius: 14px; border: 1px solid var(--g-line); }
    .code-chip { font-family: ui-monospace, Menlo, Consolas, monospace; letter-spacing: .12em; font-size: .95rem;
                 background: var(--g-bg); border: 1px dashed var(--g-line); border-radius: 8px; padding: .45rem .8rem; display: inline-block; }
    .ci-ok { width: 74px; height: 74px; border-radius: 50%; display: grid; place-items: center; font-size: 2.2rem;
             background: var(--g-accent-soft); color: var(--g-accent-dark); margin: 0 auto 1rem; }
    .ci-ok.warn { background: #fff3d6; color: #b7791f; }
</style>
@endpush

@section('content')
@include('partials.flash')

<div class="row g-3">
    <div class="col-lg-5">
        {{-- Status & tombol check-in --}}
        <div class="card mb-3">
            <div class="card-body text-center py-4">
                @if($today)
                    <div class="ci-ok"><i class="bi bi-check-lg"></i></div>
                    <h4 class="mb-1">Sudah check-in</h4>
                    <p class="text-muted mb-0">
                        Hari ini pukul <strong>{{ $today->checked_in_at->format('H.i') }}</strong>
                        @if($membership) &middot; {{ $membership->package->name }} @endif
                    </p>
                @elseif(!$membership)
                    <div class="ci-ok warn"><i class="bi bi-exclamation-lg"></i></div>
                    <h4 class="mb-1">Belum bisa check-in</h4>
                    <p class="text-muted">Kamu belum punya membership aktif.</p>
                    <a href="{{ route('member.packages.index') }}" class="btn btn-primary">Lihat Paket</a>
                @else
                    <div class="ci-ok"><i class="bi bi-door-open"></i></div>
                    <h4 class="mb-1">Siap latihan?</h4>
                    <p class="text-muted">
                        {{ $membership->package->name }} &middot; aktif sampai {{ $membership->end_date->translatedFormat('d M Y') }}
                    </p>
                    @if($selfEnabled)
                        <form action="{{ route('member.checkin.store') }}" method="POST">
                            @csrf
                            <button class="btn btn-primary btn-lg px-5"><i class="bi bi-box-arrow-in-right me-2"></i>Check-in Sekarang</button>
                        </form>
                    @else
                        <p class="small text-muted mb-0">Tunjukkan kode QR di bawah ke petugas untuk check-in.</p>
                    @endif
                @endif
            </div>
        </div>

        {{-- Kode QR pribadi --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Kode QR Kamu</h3></div>
            <div class="card-body text-center">
                <div class="qr-frame"><x-qr :text="$code" :size="210" /></div>
                <div class="mt-3"><span class="code-chip">{{ $code }}</span></div>
                <p class="small text-muted mt-3 mb-0">
                    Tunjukkan ke petugas di pintu masuk. Kode berganti setiap hari, jadi tangkapan layar lama tidak berlaku.
                </p>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="row g-3 mb-3">
            <div class="col-4"><div class="stat"><div class="label"><span>Streak</span><i class="bi bi-fire"></i></div><div class="num">{{ $streak }}</div><div class="text-muted small">hari berturut</div></div></div>
            <div class="col-4"><div class="stat"><div class="label"><span>Bulan ini</span><i class="bi bi-calendar-check"></i></div><div class="num">{{ $monthCount }}</div><div class="text-muted small">kunjungan</div></div></div>
            <div class="col-4"><div class="stat"><div class="label"><span>Total</span><i class="bi bi-trophy"></i></div><div class="num">{{ $totalCount }}</div><div class="text-muted small">kunjungan</div></div></div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Riwayat Kunjungan</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Tanggal</th><th>Jam</th><th>Paket</th><th>Via</th></tr></thead>
                        <tbody>
                            @forelse($history as $c)
                                <tr>
                                    <td>{{ $c->checked_in_at->translatedFormat('D, d M Y') }}</td>
                                    <td>{{ $c->checked_in_at->format('H.i') }}</td>
                                    <td>{{ $c->membership?->package?->name ?? '-' }}</td>
                                    <td>
                                        <span class="badge text-bg-secondary">
                                            {{ ['self' => 'Mandiri', 'scan' => 'Scan QR', 'admin' => 'Petugas'][$c->source] ?? 'Petugas' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat check-in.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $history->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
