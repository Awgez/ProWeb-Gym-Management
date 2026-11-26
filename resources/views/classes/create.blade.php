@extends('layouts.app')

@section('title', 'Tambah Kelas')
@section('page-title', 'Tambah Kelas')

@section('content')
<div class="container-fluid">

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Form Tambah Kelas Gym</h3>
        </div>

        <form action="{{ route('classes.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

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
                           value="{{ old('name') }}" placeholder="Contoh: Yoga Class" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="category" class="form-control"
                           value="{{ old('category') }}" placeholder="Contoh: Yoga" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Trainer</label>
                    <select name="trainer_id" class="form-select">
                        <option value="">Pilih Trainer (Opsional)</option>
                        @foreach($trainers as $trainer)
                            <option value="{{ $trainer->id }}"
                                {{ old('trainer_id') == $trainer->id ? 'selected' : '' }}>
                                {{ $trainer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal dan Jam Mulai</label>
                        <input type="datetime-local" name="start_at" class="form-control"
                               value="{{ old('start_at') }}" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal dan Jam Selesai</label>
                        <input type="datetime-local" name="end_at" class="form-control"
                               value="{{ old('end_at') }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kuota Peserta</label>
                    <input type="number" name="quota" class="form-control"
                           value="{{ old('quota') }}" min="1" placeholder="Contoh: 20" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Foto Kelas</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <small class="text-muted">Format JPG, PNG, WEBP. Maksimal 2 MB.</small>
                </div>

            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Simpan Kelas</button>
                <a href="{{ route('classes.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>

</div>
@endsection
