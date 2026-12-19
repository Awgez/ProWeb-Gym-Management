@extends('layouts.app')

@section('title', 'Detail Pembayaran')
@section('page-title', $payment->invoice_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('payments.index') }}">Pembayaran</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
@include('partials.flash')
@php $isAdmin = auth()->user()->isAdmin(); @endphp

<div class="row g-3">
    {{-- Rincian transaksi --}}
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Rincian</h3>
                <span class="badge text-bg-{{ $payment->status_color }}">{{ $payment->status_label }}</span>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Member</dt><dd class="col-7">{{ $payment->user->name }}</dd>
                    <dt class="col-5">Paket</dt><dd class="col-7">{{ $payment->membership->package->name }}</dd>
                    <dt class="col-5">Jumlah</dt><dd class="col-7 fw-semibold">@rupiah($payment->amount)</dd>
                    <dt class="col-5">Metode</dt><dd class="col-7">{{ $payment->method_label }}</dd>
                    <dt class="col-5">Dibuat</dt><dd class="col-7">{{ $payment->created_at->translatedFormat('d M Y H:i') }}</dd>
                    @if($payment->paid_at)
                        <dt class="col-5">Dibayar</dt><dd class="col-7">{{ $payment->paid_at->translatedFormat('d M Y H:i') }}</dd>
                    @endif
                    @if($payment->verifier)
                        <dt class="col-5">Diverifikasi</dt><dd class="col-7">{{ $payment->verifier->name }}</dd>
                    @endif
                    @if($payment->note)
                        <dt class="col-5">Catatan</dt><dd class="col-7 text-danger">{{ $payment->note }}</dd>
                    @endif
                </dl>
            </div>
            <div class="card-footer">
                <a href="{{ route('payments.invoice', $payment) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-printer me-1"></i>Invoice
                </a>
            </div>
        </div>
    </div>

    {{-- Bukti pembayaran --}}
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Bukti Pembayaran</h3></div>
            <div class="card-body">
                @if($payment->isOpen())
                    @php $tabQris = $payment->method === 'qris'; @endphp
                    <ul class="nav nav-pills mb-3" role="tablist">
                        <li class="nav-item"><button type="button" class="nav-link {{ $tabQris ? '' : 'active' }}" data-bs-toggle="pill" data-bs-target="#payTransfer"><i class="bi bi-bank me-1"></i>Transfer Bank</button></li>
                        <li class="nav-item"><button type="button" class="nav-link {{ $tabQris ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#payQris"><i class="bi bi-qr-code me-1"></i>QRIS</button></li>
                    </ul>
                    <div class="tab-content mb-3">
                        <div class="tab-pane fade {{ $tabQris ? '' : 'show active' }}" id="payTransfer">
                            <div class="bg-light rounded p-3 small">
                                Transfer <strong>@rupiah($payment->amount)</strong> ke
                                <strong>{{ config('gym.bank.name') }} {{ config('gym.bank.number') }}</strong>
                                a.n. {{ config('gym.bank.holder') }}, lalu unggah bukti di bawah.
                            </div>
                        </div>
                        <div class="tab-pane fade {{ $tabQris ? 'show active' : '' }}" id="payQris">
                            <div class="row g-3 align-items-center">
                                <div class="col-auto">
                                    <div class="d-inline-block bg-white p-3 rounded border"><x-qr :text="$qrisPayload" :size="190" /></div>
                                </div>
                                <div class="col">
                                    <div class="small text-muted">Scan dengan aplikasi bank atau e-wallet apa pun yang mendukung QRIS.</div>
                                    <div class="fs-4 fw-semibold my-1">@rupiah($payment->amount)</div>
                                    <div class="small">{{ config('gym.qris.merchant') }} &middot; {{ strtoupper(config('gym.qris.city')) }}</div>
                                    <div class="small text-muted mt-2">Setelah membayar, simpan bukti dan unggah di bawah (pilih metode QRIS).</div>
                                    @if($qrisDemo)
                                        <div class="alert alert-warning py-2 px-3 small mt-3 mb-0">
                                            <i class="bi bi-exclamation-triangle me-1"></i><strong>Mode demo:</strong> QR ini contoh, bukan merchant asli, jadi tidak bisa dibayar.
                                            Isi <code>GYM_QRIS_PAYLOAD</code> di <code>.env</code> dengan QRIS merchant asli.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if($payment->proof_path)
                    @if(str_ends_with($payment->proof_path, '.pdf'))
                        <a href="{{ $payment->proof_url }}" target="_blank" class="btn btn-outline-secondary btn-sm mb-2">
                            <i class="bi bi-file-earmark-pdf me-1"></i>Lihat bukti (PDF)</a>
                    @else
                        <a href="{{ $payment->proof_url }}" target="_blank">
                            <img src="{{ $payment->proof_url }}" alt="Bukti" class="img-fluid border rounded mb-2" style="max-height:260px;">
                        </a>
                    @endif

                    @if($payment->isOpen())
                        <form action="{{ route('payments.proof.destroy', $payment) }}" method="POST"
                              onsubmit="return confirm('Hapus bukti pembayaran ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Hapus bukti</button>
                        </form>
                    @endif
                @else
                    <p class="text-muted">Belum ada bukti pembayaran.</p>
                @endif

                @if($payment->isOpen())
                    <hr>
                    <form action="{{ route('payments.proof', $payment) }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label">File bukti (JPG/PNG/PDF, maks. 3 MB)</label>
                            <input type="file" name="proof" class="form-control @error('proof') is-invalid @enderror" required>
                            @error('proof') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Metode</label>
                            <select name="method" class="form-select">
                                <option value="transfer" @selected($payment->method === 'transfer')>Transfer Bank</option>
                                <option value="qris" @selected($payment->method === 'qris')>QRIS</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-primary w-100">{{ $payment->proof_path ? 'Ganti' : 'Unggah' }}</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- Panel admin --}}
        @if($isAdmin)
            <div class="card">
                <div class="card-header"><h3 class="card-title">Tindakan Admin</h3></div>
                <div class="card-body">
                    @if($payment->isOpen())
                        <form action="{{ route('payments.verify', $payment) }}" method="POST" class="row g-2 mb-3">
                            @csrf @method('PATCH')
                            <div class="col-md-4">
                                <label class="form-label">Verifikasi</label>
                                <select name="status" class="form-select" id="verifyStatus">
                                    <option value="paid">Lunas</option>
                                    <option value="rejected">Tolak</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Catatan (wajib jika ditolak)</label>
                                <input type="text" name="note" class="form-control @error('note') is-invalid @enderror"
                                       value="{{ old('note') }}">
                                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button class="btn btn-primary w-100">Simpan</button>
                            </div>
                        </form>
                    @endif

                    @if($payment->status !== 'cancelled')
                        <form action="{{ route('payments.method', $payment) }}" method="POST" class="row g-2 mb-3">
                            @csrf @method('PATCH')
                            <div class="col-md-4">
                                <label class="form-label">Metode pembayaran</label>
                                <select name="method" class="form-select">
                                    @foreach($methods as $key => $label)
                                        <option value="{{ $key }}" @selected($payment->method === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button class="btn btn-outline-secondary w-100">Ubah</button>
                            </div>
                        </form>
                    @endif

                    @if($payment->isOpen())
                        <form action="{{ route('payments.cancel', $payment) }}" method="POST"
                              onsubmit="return confirm('Batalkan transaksi ini?')">
                            @csrf @method('PATCH')
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Batalkan transaksi</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
