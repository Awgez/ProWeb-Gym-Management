@extends('layouts.app')

@section('title', 'Riwayat Booking')
@section('page-title', 'Riwayat Booking')

@section('content')
<div class="container-fluid">

    {{-- NOTIFIKASI --}}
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

    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-clock-history me-2"></i>
                Riwayat Booking Saya
            </h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode Booking</th>
                            <th>Nama Kelas</th>
                            <th>Trainer</th>
                            <th>Jadwal Kelas</th>
                            <th>Tanggal Booking</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($bookings as $booking)
                            <tr>
                                <td>
                                    {{ $loop->iteration + ($bookings->currentPage() - 1) * $bookings->perPage() }}
                                </td>

                                <td>
                                    <span class="fw-bold text-primary">
                                        {{ $booking->booking_code }}
                                    </span>
                                </td>

                                <td>
                                    {{ $booking->gymClass?->name ?? 'Kelas dihapus' }}
                                </td>

                                <td>
                                    {{ $booking->gymClass?->trainer?->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $booking->gymClass?->start_at?->format('d/m/Y H:i') ?? '-' }}
                                </td>

                                <td>
                                    {{ $booking->booked_at->format('d/m/Y H:i') }}
                                </td>

                                {{-- STATUS --}}
                                <td>
                                    @if($booking->status == 'booked')
                                        <span class="badge bg-primary">Booked</span>
                                    @elseif($booking->status == 'cancelled')
                                        <span class="badge bg-danger">Cancelled</span>
                                    @elseif($booking->status == 'attended')
                                        <span class="badge bg-success">Attended</span>
                                    @elseif($booking->status == 'no_show')
                                        <span class="badge bg-warning text-dark">No Show</span>
                                    @endif
                                </td>

                                {{-- AKSI --}}
                                <td>
                                    @if(
                                        $booking->status == 'booked' &&
                                        $booking->gymClass &&
                                        $booking->gymClass->start_at > now()
                                    )
                                        <button type="button"
                                                class="btn btn-sm btn-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#cancelModal{{ $booking->id }}">
                                            <i class="bi bi-x-circle me-1"></i>
                                            Batalkan
                                        </button>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>

                            {{-- POPUP KONFIRMASI --}}
                            @if(
                                $booking->status == 'booked' &&
                                $booking->gymClass &&
                                $booking->gymClass->start_at > now()
                            )
                                <div class="modal fade"
                                     id="cancelModal{{ $booking->id }}"
                                     tabindex="-1"
                                     aria-hidden="true">

                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">

                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">
                                                    Konfirmasi Pembatalan
                                                </h5>

                                                <button type="button"
                                                        class="btn-close"
                                                        data-bs-dismiss="modal">
                                                </button>
                                            </div>

                                            <div class="modal-body text-center p-4">

                                                <i class="bi bi-exclamation-triangle text-warning"
                                                   style="font-size:55px;"></i>

                                                <h5 class="fw-bold mt-3">
                                                    Yakin ingin membatalkan booking?
                                                </h5>

                                                <p class="text-muted mb-0">
                                                    Kelas
                                                    <strong>{{ $booking->gymClass->name }}</strong>
                                                    akan dibatalkan.
                                                </p>

                                                <p class="text-muted small mt-2">
                                                    Kode Booking:
                                                    {{ $booking->booking_code }}
                                                </p>

                                            </div>

                                            <div class="modal-footer">

                                                <button type="button"
                                                        class="btn btn-secondary"
                                                        data-bs-dismiss="modal">
                                                    Kembali
                                                </button>

                                                <form action="{{ route('member.bookings.cancel', ['booking' => $booking->id]) }}"
                                                      method="POST">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit"
                                                            class="btn btn-danger">
                                                        <i class="bi bi-x-circle me-1"></i>
                                                        Ya, Batalkan
                                                    </button>
                                                </form>

                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                        @empty
                            <tr>
                                <td colspan="8"
                                    class="text-center text-muted py-4">

                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>

                                    <strong>Belum Ada Riwayat Booking</strong>

                                    <p class="mb-0">
                                        Kamu belum memiliki riwayat booking kelas.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

            <div class="mt-3">
                {{ $bookings->links() }}
            </div>

        </div>
    </div>

</div>
@endsection
