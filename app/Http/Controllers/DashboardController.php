<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function index()
    {
        $statistik = [
            ['label' => 'Member Aktif',  'nilai' => 120, 'ikon' => 'bi-people-fill',      'warna' => 'primary'],
            ['label' => 'Kelas Minggu Ini', 'nilai' => 18, 'ikon' => 'bi-calendar-event', 'warna' => 'success'],
            ['label' => 'Check-in Hari Ini', 'nilai' => 42, 'ikon' => 'bi-door-open',     'warna' => 'warning'],
            ['label' => 'Pembayaran Pending', 'nilai' => 5, 'ikon' => 'bi-receipt',       'warna' => 'danger'],
        ];

        return view('dashboard', compact('statistik'));
    }
}