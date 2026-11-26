@extends('layouts.app')

@section('title', 'Detail Pengguna')
@section('page-title', 'Detail Pengguna')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Pengguna</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
@include('partials.flash')
<div class="card card-primary card-outline">
    <div class="card-body">
        <div class="d-flex align-items-center mb-4">
            <img src="{{ $user->profile_photo_url }}" class="rounded-circle me-3"
                 style="width:96px;height:96px;object-fit:cover;" alt="Foto">
            <div>
                <h4 class="mb-1">{{ $user->name }}</h4>
                <span class="badge text-bg-secondary text-capitalize">{{ $user->role }}</span>
                <span class="badge text-bg-{{ $user->isActive() ? 'success' : 'danger' }}">{{ $user->status }}</span>
            </div>
        </div>

        <dl class="row mb-0">
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $user->email }}</dd>
            <dt class="col-sm-3">No. Telepon</dt><dd class="col-sm-9">{{ $user->phone ?: '-' }}</dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $user->address ?: '-' }}</dd>
            <dt class="col-sm-3">Terdaftar</dt><dd class="col-sm-9">{{ $user->created_at?->format('d M Y H:i') }}</dd>
            <dt class="col-sm-3">Terakhir diubah</dt><dd class="col-sm-9">{{ $user->updated_at?->format('d M Y H:i') }}</dd>
        </dl>
    </div>
    <div class="card-footer">
        <a href="{{ route('users.edit', $user) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Edit</a>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
</div>
@endsection
