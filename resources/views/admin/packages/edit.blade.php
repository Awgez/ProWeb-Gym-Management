@extends('layouts.app')

@section('title', 'Edit Paket')
@section('page-title', 'Edit Paket')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('packages.index') }}">Paket</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
@include('partials.flash')
<div class="card">
    <form action="{{ route('packages.update', $package) }}" method="POST">
        @csrf @method('PUT')
        <div class="card-body">
            <div class="alert alert-info small">Perubahan harga hanya berlaku untuk transaksi baru; invoice lama tetap memakai harga saat dibuat.</div>
            @include('admin.packages._form')
        </div>
        <div class="card-footer">
            <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            <a href="{{ route('packages.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
