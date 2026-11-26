
@extends('layouts.app')

@section('title', 'Manajemen Booking')
@section('page-title', 'Manajemen Booking')

@section('content')
<div class="container-fluid">

    {{-- NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- STATISTIK BOOKING --}}
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Total Booking</p>
                        <h2 class="fw-bold mb-1">{{ $bookingStats['total'] }}</h2>
                        <small class="text-muted">Seluruh pemesanan</small>
                    </div>
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3">
                        <i class="bi bi-calendar-check fs-2 text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Booking Aktif</p>
                        <h2 class="fw-bold mb-1">{{ $bookingStats['booked'] }}</h2>
                        <small class="text-muted">Pemesanan aktif</small>
                    </div>
                    <div class="rounded-3 bg-success bg-opacity-10 p-3">
                        <i class="bi bi-check-circle fs-2 text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Dibatalkan</p>
                        <h2 class="fw-bold mb-1">{{ $bookingStats['cancelled'] }}</h2>
                        <small class="text-muted">Booking dibatalkan</small>
                    </div>
                    <div class="rounded-3 bg-danger bg-opacity-10 p-3">
                        <i class="bi bi-x-circle fs-2 text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Member Hadir</p>
                        <h2 class="fw-bold mb-1">{{ $bookingStats['attended'] }}</h2>
                        <small class="text-muted">Kelas telah dihadiri</small>
                    </div>
                    <div class="rounded-3 bg-info bg-opacity-10 p-3">
                        <i class="bi bi-person-check fs-2 text-info"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- DATA BOOKING --}}
    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-calendar-check me-2"></i>
                Data Booking Member
            </h5>
        </div>

        <div class="card-body">

            {{-- FILTER BOOKING --}}
            <form action="{{ route('bookings.index') }}" method="GET" class="mb-4">
                <div class="row g-3">

                    <div class="col-lg-4 col-md-6">
                        <label class="form-label">Cari Member / Kode Booking</label>
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Masukkan nama atau kode booking"
                               value="{{ request('search') }}">
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Nama Kelas</label>
                        <select name="class" class="form-select">
                            <option value="">Semua Kelas</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ request('class') == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Status Booking</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="booked" {{ request('status') == 'booked' ? 'selected' : '' }}>Booked</option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="attended" {{ request('status') == 'attended' ? 'selected' : '' }}>Attended</option>
                            <option value="no_show" {{ request('status') == 'no_show' ? 'selected' : '' }}>No Show</option>
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-6 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        <a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>

                </div>
            </form>

            {{-- TABEL BOOKING --}}
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode Booking</th>
                            <th>Nama Member</th>
                            <th>Email</th>
                            <th>Nama Kelas</th>
                            <th>Trainer</th>
                            <th>Jadwal Kelas</th>
                            <th>Tanggal Booking</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($bookings as $booking)
                            <tr>
                                <td>{{ $loop->iteration + ($bookings->currentPage() - 1) * $bookings->perPage() }}</td>

                                <td>
                                    <span class="fw-bold text-primary">
                                        {{ $booking->booking_code }}
                                    </span>
                                </td>

                                <td>{{ $booking->member?->name ?? '-' }}</td>
                                <td>{{ $booking->member?->email ?? '-' }}</td>
                                <td>{{ $booking->gymClass?->name ?? 'Kelas dihapus' }}</td>
                                <td>{{ $booking->gymClass?->trainer?->name ?? '-' }}</td>

                                <td>
                                    {{ $booking->gymClass?->start_at?->format('d/m/Y H:i') ?? '-' }}
                                </td>

                                <td>
                                    {{ $booking->booked_at?->format('d/m/Y H:i') ?? '-' }}
                                </td>

                                <td>
                                    @switch($booking->status)
                                        @case('booked')
                                            <span class="badge bg-primary">Booked</span>
                                            @break

                                        @case('cancelled')
                                            <span class="badge bg-danger">Cancelled</span>
                                            @break

                                        @case('attended')
                                            <span class="badge bg-success">Attended</span>
                                            @break

                                        @case('no_show')
                                            <span class="badge bg-warning text-dark">No Show</span>
                                            @break

                                        @default
                                            <span class="badge bg-secondary">Unknown</span>
                                    @endswitch
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                    Belum ada Member yang melakukan booking.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

            {{-- PAGINATION --}}
            <div class="mt-3">
                {{ $bookings->links() }}
            </div>

        </div>
    </div>

</div>
@endsection
