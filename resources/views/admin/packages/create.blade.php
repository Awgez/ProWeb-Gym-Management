@extends('layouts.app')

@section('title', 'Tambah Paket')
@section('page-title', 'Tambah Paket')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('packages.index') }}">Paket</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
@include('partials.flash')
<div class="card">
    <form action="{{ route('packages.store') }}" method="POST">
        @csrf
        <div class="card-body">@include('admin.packages._form')</div>
        <div class="card-footer">
            <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
            <a href="{{ route('packages.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
