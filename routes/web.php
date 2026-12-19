<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GymClassController;
use App\Http\Controllers\ClassBookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\MembershipController;
use App\Http\Controllers\Admin\CheckinController;
use App\Http\Controllers\Member\CheckinController as MemberCheckinController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Member\PackageController as MemberPackageController;
use App\Http\Controllers\PaymentController;


// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

    // Registrasi Member
    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.process');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Profil (semua role)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Admin Dashboard
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'index'])
            ->name('admin.dashboard');

        // Manajemen Pengguna (Modul 1)
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->name('users.toggle-status');
        Route::resource('users', UserController::class);

        // Paket & Keanggotaan (Modul 2)
        Route::resource('packages', PackageController::class)->except('show');
        Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
        Route::get('/memberships/create', [MembershipController::class, 'create'])->name('memberships.create');
        Route::post('/memberships', [MembershipController::class, 'store'])->name('memberships.store');
        Route::post('/memberships/{membership}/renew', [MembershipController::class, 'renew'])->name('memberships.renew');
        Route::patch('/memberships/{membership}/freeze', [MembershipController::class, 'freeze'])->name('memberships.freeze');
        Route::patch('/memberships/{membership}/unfreeze', [MembershipController::class, 'unfreeze'])->name('memberships.unfreeze');
        Route::delete('/memberships/{membership}', [MembershipController::class, 'destroy'])->name('memberships.destroy');

        // Pembayaran: tindakan khusus admin (Modul 4)
        Route::patch('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
        Route::patch('/payments/{payment}/method', [PaymentController::class, 'updateMethod'])->name('payments.method');
        Route::patch('/payments/{payment}/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');

        // Check-in & Laporan (Modul 5)
        Route::post('/checkins/scan', [CheckinController::class, 'scan'])->name('checkins.scan');
        Route::resource('checkins', CheckinController::class)->except(['show', 'create']);
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
        Route::delete('/reports-expired', [ReportController::class, 'purge'])->name('reports.purge');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');
        Route::resource('classes', GymClassController::class)
    ->names('classes');
    // Manajemen Booking Member
    Route::get('/bookings', [ClassBookingController::class, 'adminIndex'])
    ->name('bookings.index');
    });

    // Trainer Dashboard
    Route::middleware('role:trainer')->group(function () {
        Route::get('/trainer/dashboard', [DashboardController::class, 'index'])
            ->name('trainer.dashboard');
    });

    // Member Dashboard
Route::middleware('role:member')->group(function () {
    Route::get('/member/dashboard', [DashboardController::class, 'index'])
        ->name('member.dashboard');

    // Paket & keanggotaan member
    Route::get('/member/packages', [MemberPackageController::class, 'index'])->name('member.packages.index');
    Route::post('/member/packages/{package}/buy', [MemberPackageController::class, 'buy'])->name('member.packages.buy');
    Route::get('/member/memberships', [MemberPackageController::class, 'memberships'])->name('member.memberships.index');

    // Check-in member (kode QR + check-in mandiri)
    Route::get('/member/checkin', [MemberCheckinController::class, 'index'])->name('member.checkin.index');
    Route::post('/member/checkin', [MemberCheckinController::class, 'store'])->name('member.checkin.store');

    // Melihat daftar kelas
    Route::get('/member/classes', [ClassBookingController::class, 'index'])
        ->name('member.classes.index');

    // Melakukan booking kelas
    Route::post('/member/classes/{class}/booking', [ClassBookingController::class, 'store'])
        ->name('member.classes.booking');
});

    // Pembayaran & invoice (admin melihat semua, member hanya miliknya)
    Route::middleware('role:admin,member')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/invoice', [PaymentController::class, 'invoice'])->name('payments.invoice');
        Route::post('/payments/{payment}/proof', [PaymentController::class, 'uploadProof'])->name('payments.proof');
        Route::delete('/payments/{payment}/proof', [PaymentController::class, 'destroyProof'])->name('payments.proof.destroy');
    });

    // General Dashboard - Redirect Based on Role
    Route::get('/dashboard', function () {
        return match (auth()->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'trainer' => redirect()->route('trainer.dashboard'),
            'member' => redirect()->route('member.dashboard'),
            default => abort(403),
        };
    })->name('dashboard');
    // Riwayat booking member
Route::get('/member/booking-history', [ClassBookingController::class, 'history'])
    ->name('member.bookings.history');
});
// Membatalkan booking kelas
Route::patch('/member/booking/{booking}/cancel', [ClassBookingController::class, 'cancel'])
    ->name('member.bookings.cancel');

// Root Redirect
Route::redirect('/', '/login');
