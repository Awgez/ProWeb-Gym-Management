@extends('layouts.app')

@section('title', 'Edit Kelas')
@section('page-title', 'Edit Kelas')

@section('content')
<div class="container-fluid">

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Form Edit Kelas</h3>
        </div>

        <form action="{{ route('classes.update', ['class' => $gymClass->id]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="card-body">

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label">Nama Kelas</label>
                    <input type="text" name="name" class="form-control"
                           value="{{ old('name', $gymClass->name) }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="category" class="form-control"
                           value="{{ old('category', $gymClass->category) }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description', $gymClass->description) }}</textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Trainer</label>
                    <select name="trainer_id" class="form-select">
                        <option value="">Pilih Trainer (Opsional)</option>
                        @foreach($trainers as $trainer)
                            <option value="{{ $trainer->id }}"
                                {{ old('trainer_id', $gymClass->trainer_id) == $trainer->id ? 'selected' : '' }}>
                                {{ $trainer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal dan Jam Mulai</label>
                        <input type="datetime-local" name="start_at" class="form-control"
                               value="{{ old('start_at', $gymClass->start_at->format('Y-m-d\TH:i')) }}" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal dan Jam Selesai</label>
                        <input type="datetime-local" name="end_at" class="form-control"
                               value="{{ old('end_at', $gymClass->end_at->format('Y-m-d\TH:i')) }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kuota Peserta</label>
                    <input type="number" name="quota" class="form-control"
                           value="{{ old('quota', $gymClass->quota) }}" min="1" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status Kelas</label>
                    <select name="status" class="form-select" required>
                        <option value="open" {{ old('status', $gymClass->status) == 'open' ? 'selected' : '' }}>Dibuka</option>
                        <option value="closed" {{ old('status', $gymClass->status) == 'closed' ? 'selected' : '' }}>Ditutup</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Foto Kelas</label>
                    @if($gymClass->photo)
                        <div class="mb-2">
          <<form action="{{ route('classes.update', ['class' => $gymClass->id]) }}" method="POST" enctype="multipart/form-data">
                                 width="120" class="rounded">
                        </div>
                    @endif
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <small class="text-muted">Kosongkan jika tidak ingin mengganti foto.</small>
                </div>

            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('classes.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>

</div>
@endsection
