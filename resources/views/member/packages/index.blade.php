@extends('layouts.app')

@section('title', 'Paket Membership')
@section('page-title', 'Paket Membership')

@section('breadcrumb')
    <li class="breadcrumb-item active">Paket</li>
@endsection

@section('content')
@include('partials.flash')

@if($current)
    <div class="alert alert-info d-flex justify-content-between align-items-center">
        <span>Keanggotaan kamu: <strong>{{ $current->package->name }}</strong> —
            <span class="badge text-bg-{{ $current->status_color }}">{{ $current->status_label }}</span>
            @if($current->end_date) · berakhir {{ $current->end_date->translatedFormat('d M Y') }} @endif
        </span>
        <a href="{{ route('member.memberships.index') }}" class="btn btn-sm btn-outline-secondary">Riwayat</a>
    </div>
@endif

<div class="row g-3">
    @forelse($packages as $p)
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="text-muted small text-uppercase fw-semibold">{{ $p->duration_label }}</div>
                    <h4 class="mb-1">{{ $p->name }}</h4>
                    <div class="mb-3" style="font-family:var(--g-head);font-size:2rem;font-weight:700;">@rupiah($p->price)</div>

                    <ul class="list-unstyled small mb-4">
                        @foreach($p->facility_list as $f)
                            <li class="mb-1"><i class="bi bi-check2 text-primary me-2"></i>{{ $f }}</li>
                        @endforeach
                    </ul>

                    <form action="{{ route('member.packages.buy', $p) }}" method="POST" class="mt-auto"
                          onsubmit="return confirm('Beli paket {{ $p->name }}?')">
                        @csrf
                        <button class="btn btn-primary w-100">Beli Paket</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info text-center">Belum ada paket yang ditawarkan.</div></div>
    @endforelse
</div>
@endsection
