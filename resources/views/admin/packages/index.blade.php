@extends('layouts.app')

@section('title', 'Paket Membership')
@section('page-title', 'Paket Membership')

@section('breadcrumb')
    <li class="breadcrumb-item active">Paket</li>
@endsection

@section('content')
@include('partials.flash')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Katalog Paket</h3>
        <a href="{{ route('packages.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Paket</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Paket</th><th>Durasi</th><th>Harga</th><th>Fasilitas</th><th>Dipakai</th><th>Status</th><th width="130">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($packages as $p)
                        <tr>
                            <td class="fw-semibold">{{ $p->name }}</td>
                            <td>{{ $p->duration_label }}</td>
                            <td>@rupiah($p->price)</td>
                            <td class="small text-muted">{{ \Illuminate\Support\Str::limit(implode(', ', $p->facility_list), 60) ?: '-' }}</td>
                            <td>{{ $p->memberships_count }}x</td>
                            <td>
                                <span class="badge text-bg-{{ $p->is_active ? 'success' : 'secondary' }}">
                                    {{ $p->is_active ? 'Ditawarkan' : 'Nonaktif' }}</span>
                            </td>
                            <td>
                                <a href="{{ route('packages.edit', $p) }}" class="btn btn-sm btn-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('packages.destroy', $p) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus paket {{ $p->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada paket.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
