@extends('layouts.app')

@section('title', 'Booking Kelas')
@section('page-title', 'Booking Kelas')

@section('content')
<div class="container-fluid">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        @forelse($classes as $class)
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm border-0">

                    {{-- GAMBAR KELAS --}}
                    @if($class->photo)
                        <img src="{{ asset('storage/' . $class->photo) }}"
                             class="card-img-top"
                             alt="{{ $class->name }}"
                             style="height:200px; object-fit:cover;">
                    @else
                        <div class="bg-light d-flex align-items-center justify-content-center"
                             style="height:200px;">
                            <i class="bi bi-activity fs-1 text-secondary"></i>
                        </div>
                    @endif

                    {{-- INFORMASI KELAS --}}
                    <div class="card-body">
                        <span class="badge bg-primary">
                            {{ $class->category }}
                        </span>

                        <h5 class="mt-2 fw-bold">{{ $class->name }}</h5>

                        <p class="text-muted">
                            {{ $class->description ?? 'Tidak ada deskripsi kelas.' }}
                        </p>

                        <hr>

                        <p class="mb-2">
                            <i class="bi bi-person me-2"></i>
                            Trainer: {{ $class->trainer?->name ?? 'Belum ditentukan' }}
                        </p>

                        <p class="mb-2">
                            <i class="bi bi-calendar me-2"></i>
                            {{ $class->start_at->format('d/m/Y H:i') }}
                        </p>

                        <p class="mb-2">
                            <i class="bi bi-people me-2"></i>
                            Kuota tersedia:
                            <strong>
                                {{ max(0, $class->quota - $class->booked_count) }}
                                / {{ $class->quota }}
                            </strong>
                        </p>
                    </div>

                    {{-- TOMBOL BOOKING --}}
                    <div class="card-footer bg-white border-0 p-3">
                        @if($class->booked_count >= $class->quota)
                            <button class="btn btn-secondary w-100" disabled>
                                <i class="bi bi-x-circle me-1"></i>
                                Kuota Penuh
                            </button>
                        @else
                            <button type="button"
                                    class="btn btn-primary w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#bookingModal{{ $class->id }}">
                                <i class="bi bi-calendar-check me-1"></i>
                                Booking Sekarang
                            </button>
                        @endif
                    </div>

                </div>
            </div>

            {{-- POPUP KONFIRMASI BOOKING --}}
            @if($class->booked_count < $class->quota)
                <div class="modal fade"
                     id="bookingModal{{ $class->id }}"
                     tabindex="-1"
                     aria-hidden="true">

                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow">

                            <div class="modal-header">
                                <h5 class="modal-title fw-bold">
                                    <i class="bi bi-calendar-check text-primary me-2"></i>
                                    Konfirmasi Booking
                                </h5>
                                <button type="button"
                                        class="btn-close"
                                        data-bs-dismiss="modal"></button>
                            </div>

                            <div class="modal-body text-center p-4">

                                <div class="mb-3">
                                    <i class="bi bi-question-circle text-primary"
                                       style="font-size:55px;"></i>
                                </div>

                                <h5 class="fw-bold">{{ $class->name }}</h5>

                                <p class="text-muted mb-3">
                                    Apakah kamu yakin ingin booking kelas ini?
                                </p>

                                <div class="bg-light rounded p-3 text-start">
                                    <p class="mb-2">
                                        <strong>Kategori:</strong>
                                        {{ $class->category }}
                                    </p>

                                    <p class="mb-2">
                                        <strong>Trainer:</strong>
                                        {{ $class->trainer?->name ?? 'Belum ditentukan' }}
                                    </p>

                                    <p class="mb-0">
                                        <strong>Jadwal:</strong>
                                        {{ $class->start_at->format('d/m/Y H:i') }}
                                    </p>
                                </div>

                            </div>

                            <div class="modal-footer">
                                <button type="button"
                                        class="btn btn-secondary"
                                        data-bs-dismiss="modal">
                                    Batal
                                </button>

                                <form action="{{ route('member.classes.booking', ['class' => $class->id]) }}"
                                      method="POST">
                                    @csrf

                                    <button type="submit" class="btn btn-primary">
                                        Ya, Booking Sekarang
                                    </button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            @endif

        @empty
            <div class="col-12">
                <div class="alert alert-info text-center">
                    Belum ada kelas yang tersedia.
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-3">
        {{ $classes->links() }}
    </div>

</div>
@endsection
