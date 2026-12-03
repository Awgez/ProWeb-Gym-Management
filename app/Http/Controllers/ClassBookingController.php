<?php

namespace App\Http\Controllers;

use App\Models\GymClass;
use App\Models\ClassBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClassBookingController extends Controller
{
    // Menampilkan daftar kelas untuk Member
    public function index()
    {
        $classes = GymClass::with('trainer')
            ->withCount([
                'bookings as booked_count' => function ($query) {
                    $query->where('status', 'booked');
                }
            ])
            ->where('status', 'open')
            ->where('start_at', '>', now())
            ->latest('start_at')
            ->paginate(9);

        return view('member.classes.index', compact('classes'));
    }

    // Proses booking kelas
    public function store(Request $request, GymClass $class)
    {
        // Membership harus aktif (aturan dari Modul 2)
        if (!auth()->user()->hasActiveMembership()) {
            return back()->with('error', 'Booking ditolak: membership kamu belum aktif atau sudah kedaluwarsa.');
        }

        if ($class->status !== 'open') {
            return back()->with('error', 'Kelas sudah ditutup.');
        }

        if ($class->start_at <= now()) {
            return back()->with('error', 'Kelas sudah dimulai atau selesai.');
        }

        // Cek apakah member sudah booking kelas ini
        $existingBooking = ClassBooking::where('gym_class_id', $class->id)
            ->where('user_id', auth()->id())
            ->where('status', 'booked')
            ->exists();

        if ($existingBooking) {
            return back()->with('error', 'Kamu sudah booking kelas ini.');
        }

        // Cek kuota kelas
        $bookedCount = ClassBooking::where('gym_class_id', $class->id)
            ->where('status', 'booked')
            ->count();

        if ($bookedCount >= $class->quota) {
            return back()->with('error', 'Maaf, kuota kelas sudah penuh.');
        }

        ClassBooking::create([
            'gym_class_id' => $class->id,
            'user_id' => auth()->id(),
            'booking_code' => 'BK-' . strtoupper(Str::random(8)),
            'status' => 'booked',
            'booked_at' => now(),
        ]);

        return redirect()->route('member.classes.index')
            ->with('success', 'Booking kelas berhasil!');
    }
    // Menampilkan riwayat booking member
public function history()
{
    $bookings = ClassBooking::with('gymClass.trainer')
        ->where('user_id', auth()->id())
        ->latest('booked_at')
        ->paginate(10);

    return view('member.classes.history', compact('bookings'));
}
// Membatalkan booking kelas
public function cancel(ClassBooking $booking)
{
    // Pastikan booking milik member yang sedang login
    if ($booking->user_id !== auth()->id()) {
        abort(403, 'Kamu tidak memiliki akses ke booking ini.');
    }

    // Hanya booking aktif yang bisa dibatalkan
    if ($booking->status !== 'booked') {
        return back()->with('error', 'Booking ini sudah tidak aktif.');
    }

    // Kelas harus belum dimulai
    if (!$booking->gymClass || $booking->gymClass->start_at <= now()) {
        return back()->with('error', 'Booking tidak bisa dibatalkan karena kelas sudah dimulai.');
    }

    $booking->update([
        'status' => 'cancelled'
    ]);

    return back()->with('success', 'Booking berhasil dibatalkan.');
}
// Menampilkan semua booking untuk Admin

public function adminIndex(Request $request)
{
    $query = ClassBooking::with([
        'member',
        'gymClass.trainer'
    ]);

    // Pencarian Member atau Kode Booking
    if ($request->filled('search')) {
        $search = $request->search;

        $query->where(function ($q) use ($search) {
            $q->where('booking_code', 'like', "%{$search}%")
                ->orWhereHas('member', function ($member) use ($search) {
                    $member->where('name', 'like', "%{$search}%");
                });
        });
    }

    // Filter Kelas
    if ($request->filled('class')) {
        $query->where('gym_class_id', $request->class);
    }

    // Filter Status
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    $bookings = $query->latest('booked_at')
        ->paginate(10)
        ->withQueryString();

    $classes = GymClass::orderBy('name')->get();

    // Statistik seluruh booking
    $bookingStats = [
        'total' => ClassBooking::count(),
        'booked' => ClassBooking::where('status', 'booked')->count(),
        'cancelled' => ClassBooking::where('status', 'cancelled')->count(),
        'attended' => ClassBooking::where('status', 'attended')->count(),
    ];

    return view('admin.bookings.index', compact(
        'bookings',
        'classes',
        'bookingStats'
    ));
}

}
