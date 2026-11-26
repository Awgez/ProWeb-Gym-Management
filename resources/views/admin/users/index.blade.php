@extends('layouts.app')

@section('title', 'Pengguna')
@section('page-title', 'Manajemen Pengguna')

@section('breadcrumb')
    <li class="breadcrumb-item active">Pengguna</li>
@endsection

@section('content')
@include('partials.flash')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Daftar Pengguna</h3>
        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Tambah Pengguna
        </a>
    </div>

    <div class="card-body">
        <form action="{{ route('users.index') }}" method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control"
                       placeholder="Cari nama atau email..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <select name="role" class="form-select">
                    <option value="">Semua Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-secondary">Cari</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Pengguna</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th width="220">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td>{{ $users->firstItem() + $loop->index }}</td>
                            <td>
                                <img src="{{ $u->profile_photo_url }}" class="rounded-circle me-2"
                                     style="width:32px;height:32px;object-fit:cover;" alt="">
                                {{ $u->name }}
                            </td>
                            <td>{{ $u->email }}</td>
                            <td><span class="badge text-bg-secondary text-capitalize">{{ $u->role }}</span></td>
                            <td>
                                <span class="badge text-bg-{{ $u->isActive() ? 'success' : 'danger' }}">
                                    {{ $u->isActive() ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('users.show', $u) }}" class="btn btn-info btn-sm" title="Detail">
                                    <i class="bi bi-eye"></i></a>
                                <a href="{{ route('users.edit', $u) }}" class="btn btn-warning btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i></a>

                                @if($u->id !== auth()->id())
                                    <form action="{{ route('users.toggle-status', $u) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-{{ $u->isActive() ? 'secondary' : 'success' }}"
                                                title="{{ $u->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <i class="bi bi-{{ $u->isActive() ? 'person-dash' : 'person-check' }}"></i>
                                        </button>
                                    </form>

                                    @unless($u->isActive())
                                        <form action="{{ route('users.destroy', $u) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Hapus akun {{ $u->name }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" title="Hapus">
                                                <i class="bi bi-trash"></i></button>
                                        </form>
                                    @endunless
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Tidak ada pengguna.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $users->links() }}</div>
    </div>
</div>
@endsection
