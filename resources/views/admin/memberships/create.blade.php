@extends('layouts.app')

@section('title', 'Daftarkan Member')
@section('page-title', 'Daftarkan Member ke Paket')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('memberships.index') }}">Keanggotaan</a></li>
    <li class="breadcrumb-item active">Daftarkan</li>
@endsection

@section('content')
@include('partials.flash')
<div class="card" style="max-width:640px">
    <form action="{{ route('memberships.store') }}" method="POST">
        @csrf
        <div class="card-body">
            <p class="text-muted small">Status awal keanggotaan <strong>pending</strong> sampai pembayaran diverifikasi lunas.</p>

            <div class="mb-3">
                <label class="form-label">Member</label>
                <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                    <option value="">— pilih member —</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" @selected(old('user_id') == $m->id)>{{ $m->name }} ({{ $m->email }})</option>
                    @endforeach
                </select>
                @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Paket</label>
                <select name="package_id" class="form-select @error('package_id') is-invalid @enderror" required>
                    <option value="">— pilih paket —</option>
                    @foreach($packages as $p)
                        <option value="{{ $p->id }}" @selected(old('package_id') == $p->id)>
                            {{ $p->name }} — {{ $p->duration_label }} — Rp {{ number_format($p->price, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
                @error('package_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Metode pembayaran</label>
                <select name="method" class="form-select">
                    @foreach(\App\Models\Payment::METHODS as $key => $label)
                        <option value="{{ $key }}" @selected(old('method', 'transfer') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary">Daftarkan</button>
            <a href="{{ route('memberships.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
