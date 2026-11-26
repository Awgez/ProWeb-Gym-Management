@extends('layouts.app')

@section('title', 'Kelas & Booking')
@section('page-title', 'Kelas & Booking')

@section('content')
<div class="container-fluid">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Daftar Kelas Gym</h3>
            <a href="{{ route('classes.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Tambah Kelas
            </a>
        </div>

        <div class="card-body">

            <form action="{{ route('classes.index') }}" method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control"
                           placeholder="Cari nama atau kategori kelas..."
                           value="{{ request('search') }}">
                </div>

                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}"
                                {{ request('category') == $category ? 'selected' : '' }}>
                                {{ $category }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <button type="submit" class="btn btn-secondary">Cari</button>
                    <a href="{{ route('classes.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Nama Kelas</th>
                            <th>Kategori</th>
                            <th>Trainer</th>
                            <th>Jadwal</th>
                            <th>Kuota</th>
                            <th>Status</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($classes as $class)
                            <tr>
                                <td>{{ $classes->firstItem() + $loop->index }}</td>
                                <td>{{ $class->name }}</td>
                                <td>{{ $class->category }}</td>
                                <td>{{ $class->trainer?->name ?? 'Belum ditentukan' }}</td>
                                <td>
                                    {{ $class->start_at->format('d/m/Y H:i') }}
                                    <br>
                                    <small class="text-muted">
                                        sampai {{ $class->end_at->format('H:i') }}
                                    </small>
                                </td>
                                <td>{{ $class->quota }} orang</td>
                                <td>
                                    @if($class->status == 'open')
                                        <span class="badge bg-success">Dibuka</span>
                                    @else
                                        <span class="badge bg-secondary">Ditutup</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('classes.edit', $class) }}"
                                       class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <button type="button" class="btn btn-danger btn-sm"
        data-bs-toggle="modal"
        data-bs-target="#deleteModal{{ $class->id }}">
    Hapus
</button>

<div class="modal fade" id="deleteModal{{ $class->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body text-center">
                <i class="bi bi-exclamation-triangle text-warning fs-1"></i>
                <h5 class="mt-3">Yakin ingin menghapus kelas ini?</h5>
                <p class="text-muted mb-0">
                    Kelas <strong>{{ $class->name }}</strong> akan dihapus.
                </p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Batal
                </button>

                <form action="{{ route('classes.destroy', ['class' => $class->id]) }}"
                      method="POST">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-danger">
                        Ya, Hapus
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Belum ada data kelas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $classes->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
