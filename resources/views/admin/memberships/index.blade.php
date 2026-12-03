@extends('layouts.app')

@section('title', 'Keanggotaan')
@section('page-title', 'Keanggotaan Member')

@section('breadcrumb')
    <li class="breadcrumb-item active">Keanggotaan</li>
@endsection

@section('content')
@include('partials.flash')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Daftar Keanggotaan</h3>
        <a href="{{ route('memberships.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Daftarkan Member</a>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Cari nama atau email member..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $key => [$label])
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-secondary">Filter</button>
                <a href="{{ route('memberships.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Member</th><th>Paket</th><th>Mulai</th><th>Berakhir</th><th>Status</th><th width="190">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($memberships as $m)
                        <tr>
                            <td>{{ $m->user->name }}<div class="small text-muted">{{ $m->user->email }}</div></td>
                            <td>{{ $m->package->name }}</td>
                            <td>{{ $m->start_date?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td>
                                {{ $m->end_date?->translatedFormat('d M Y') ?? '-' }}
                                @if($m->display_status === 'expiring')
                                    <div class="small text-muted">{{ today()->diffInDays($m->end_date) }} hari lagi</div>
                                @endif
                            </td>
                            <td><span class="badge text-bg-{{ $m->status_color }}">{{ $m->status_label }}</span></td>
                            <td>
                                @if($m->canRenew())
                                    <form action="{{ route('memberships.renew', $m) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Buat perpanjangan untuk {{ $m->user->name }}?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" title="Perpanjang"><i class="bi bi-arrow-repeat"></i></button>
                                    </form>
                                @endif

                                @if($m->canFreeze())
                                    <form action="{{ route('memberships.freeze', $m) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-secondary" title="Bekukan"><i class="bi bi-snow"></i></button>
                                    </form>
                                @elseif($m->status === 'frozen')
                                    <form action="{{ route('memberships.unfreeze', $m) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-success" title="Lepas freeze"><i class="bi bi-play-fill"></i></button>
                                    </form>
                                @endif

                                @if($m->canCancel())
                                    <form action="{{ route('memberships.destroy', $m) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Batalkan keanggotaan ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-danger" title="Batalkan"><i class="bi bi-x-lg"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada keanggotaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $memberships->links() }}</div>
    </div>
</div>
@endsection
