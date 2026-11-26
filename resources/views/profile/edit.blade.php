@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Profil</li>
@endsection

@section('content')
@include('partials.flash')

<div class="row">
    {{-- Edit profil --}}
    <div class="col-lg-7">
        <div class="card card-primary card-outline mb-4">
            <div class="card-header"><h3 class="card-title">Informasi Profil</h3></div>

            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="card-body">

                    <div class="d-flex align-items-center mb-4">
                        <img src="{{ $user->profile_photo_url }}" alt="Foto profil"
                             class="rounded-circle me-3" style="width:80px;height:80px;object-fit:cover;">
                        <div>
                            <input type="file" name="photo" accept="image/*"
                                   class="form-control @error('photo') is-invalid @enderror">
                            <div class="form-text">JPG/PNG/WEBP, maks. 2 MB.</div>
                            @error('photo') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror">
                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" rows="3"
                                  class="form-control @error('address') is-invalid @enderror">{{ old('address', $user->address) }}</textarea>
                        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-6"><span class="text-muted">Role:</span>
                            <span class="badge text-bg-secondary text-capitalize">{{ $user->role }}</span></div>
                        <div class="col-6"><span class="text-muted">Status:</span>
                            <span class="badge text-bg-{{ $user->isActive() ? 'success' : 'danger' }}">{{ $user->status }}</span></div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>

            @if($user->profile_photo_path)
                <form action="{{ route('profile.photo.destroy') }}" method="POST"
                      class="px-3 pb-3" onsubmit="return confirm('Hapus foto profil?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash"></i> Hapus foto
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Ubah password --}}
    <div class="col-lg-5">
        <div class="card card-warning card-outline mb-4">
            <div class="card-header"><h3 class="card-title">Ubah Password</h3></div>

            <form action="{{ route('profile.password') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Password saat ini</label>
                        <input type="password" name="current_password" autocomplete="current-password"
                               class="form-control @error('current_password', 'password') is-invalid @enderror" required>
                        @error('current_password', 'password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password baru</label>
                        <input type="password" name="password" autocomplete="new-password"
                               class="form-control @error('password', 'password') is-invalid @enderror" required>
                        @error('password', 'password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Konfirmasi password baru</label>
                        <input type="password" name="password_confirmation" autocomplete="new-password"
                               class="form-control" required>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key"></i> Ubah Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
