@extends('layouts.app')

@section('title', 'Pembayaran')
@section('page-title', auth()->user()->isAdmin() ? 'Pembayaran' : 'Pembayaran Saya')

@section('breadcrumb')
    <li class="breadcrumb-item active">Pembayaran</li>
@endsection

@section('content')
@include('partials.flash')

<div class="card">
    <div class="card-header"><h3 class="card-title">Riwayat Transaksi</h3></div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            @if(auth()->user()->isAdmin())
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Cari invoice atau nama member..."
                           value="{{ request('search') }}">
                </div>
            @endif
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
                <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        @if(auth()->user()->isAdmin()) <th>Member</th> @endif
                        <th>Paket</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th width="110">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $p)
                        <tr>
                            <td class="fw-semibold">{{ $p->invoice_number }}</td>
                            @if(auth()->user()->isAdmin()) <td>{{ $p->user->name }}</td> @endif
                            <td>{{ $p->membership->package->name }}</td>
                            <td>@rupiah($p->amount)</td>
                            <td>{{ $p->method_label }}</td>
                            <td><span class="badge text-bg-{{ $p->status_color }}">{{ $p->status_label }}</span></td>
                            <td>{{ $p->created_at->translatedFormat('d M Y') }}</td>
                            <td>
                                <a href="{{ route('payments.show', $p) }}" class="btn btn-sm btn-outline-secondary">
                                    {{ auth()->user()->isAdmin() ? 'Detail' : ($p->isOpen() ? 'Bayar' : 'Detail') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $payments->links() }}</div>
    </div>
</div>
@endsection
