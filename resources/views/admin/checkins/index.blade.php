@extends('layouts.app')

@section('title', 'Check-in')
@section('page-title', 'Check-in Member')

@section('breadcrumb')
    <li class="breadcrumb-item active">Check-in</li>
@endsection

@section('content')
@include('partials.flash')

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="bi bi-qr-code-scan me-2"></i>Scan Kode Member</h3></div>
    <form action="{{ route('checkins.scan') }}" method="POST">
        @csrf
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-9">
                <label class="form-label">Pindai QR member dengan scanner, atau ketik kodenya</label>
                <input type="text" name="code" class="form-control form-control-lg @error('code') is-invalid @enderror"
                       placeholder="GYM-12-A1B2C3D4" autocomplete="off" autofocus required>
                @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3"><button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Check-in</button></div>
        </div>
    </form>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Catat Check-in Manual</h3></div>
    <form action="{{ route('checkins.store') }}" method="POST">
        @csrf
        <div class="card-body row g-2">
            <div class="col-md-4">
                <label class="form-label">Member</label>
                <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                    <option value="">— pilih member —</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" @selected(old('user_id') == $m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
                @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Waktu (kosongkan = sekarang)</label>
                <input type="datetime-local" name="checked_in_at" value="{{ old('checked_in_at') }}"
                       class="form-control @error('checked_in_at') is-invalid @enderror">
                @error('checked_in_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Catatan</label>
                <input type="text" name="note" value="{{ old('note') }}" class="form-control">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100"><i class="bi bi-door-open me-1"></i>Check-in</button>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Kunjungan {{ $date->translatedFormat('d F Y') }}</h3></div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3"><input type="date" name="date" value="{{ $date->toDateString() }}" class="form-control"></div>
            <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama member..."></div>
            <div class="col-md-5">
                <button class="btn btn-secondary">Tampilkan</button>
                <a href="{{ route('checkins.index') }}" class="btn btn-outline-secondary">Hari ini</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Jam</th><th>Member</th><th>Paket</th><th>Catatan</th><th>Via</th><th>Dicatat oleh</th><th width="100">Aksi</th></tr></thead>
                <tbody>
                    @forelse($checkins as $c)
                        <tr>
                            <td>{{ $c->checked_in_at->format('H:i') }}</td>
                            <td>{{ $c->member->name }}</td>
                            <td>{{ $c->membership?->package?->name ?? '-' }}</td>
                            <td class="text-muted">{{ $c->note ?: '-' }}</td>
                            <td><span class="badge text-bg-secondary">{{ ['self' => 'Mandiri', 'scan' => 'Scan QR', 'admin' => 'Manual'][$c->source] ?? 'Manual' }}</span></td>
                            <td class="text-muted">{{ $c->recorder?->name ?? '-' }}</td>
                            <td>
                                <a href="{{ route('checkins.edit', $c) }}" class="btn btn-sm btn-warning" title="Koreksi"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('checkins.destroy', $c) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus data check-in ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada check-in pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $checkins->links() }}</div>
    </div>
</div>
@endsection
