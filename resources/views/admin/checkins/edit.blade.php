@extends('layouts.app')

@section('title', 'Koreksi Check-in')
@section('page-title', 'Koreksi Check-in')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('checkins.index') }}">Check-in</a></li>
    <li class="breadcrumb-item active">Koreksi</li>
@endsection

@section('content')
@include('partials.flash')
<div class="card" style="max-width:640px">
    <form action="{{ route('checkins.update', $checkin) }}" method="POST">
        @csrf @method('PUT')
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label">Member</label>
                <select name="user_id" class="form-select" required>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" @selected(old('user_id', $checkin->user_id) == $m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Waktu check-in</label>
                <input type="datetime-local" name="checked_in_at" required
                       value="{{ old('checked_in_at', $checkin->checked_in_at->format('Y-m-d\TH:i')) }}"
                       class="form-control @error('checked_in_at') is-invalid @enderror">
                @error('checked_in_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Catatan</label>
                <input type="text" name="note" value="{{ old('note', $checkin->note) }}" class="form-control">
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('checkins.index', ['date' => $checkin->checked_in_at->toDateString()]) }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
