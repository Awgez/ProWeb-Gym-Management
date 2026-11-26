@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('page-title', 'Edit Pengguna')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Pengguna</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
@include('partials.flash')
<div class="card card-primary card-outline">
    <form action="{{ route('users.update', $user) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card-body">
            @if($user->id === auth()->id())
                <div class="alert alert-info">Ini akun Anda sendiri — role dan status tidak dapat diubah.</div>
            @endif
            @include('admin.users._form')
        </div>
        <div class="card-footer">
            <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
