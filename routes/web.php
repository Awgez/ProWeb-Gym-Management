<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GymClassController;
use App\Http\Controllers\ClassBookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserController;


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

    // Melihat daftar kelas
    Route::get('/member/classes', [ClassBookingController::class, 'index'])
        ->name('member.classes.index');

    // Melakukan booking kelas
    Route::post('/member/classes/{class}/booking', [ClassBookingController::class, 'store'])
        ->name('member.classes.booking');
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
