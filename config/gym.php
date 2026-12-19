<?php

return [
    // Info rekening yang tampil di halaman pembayaran member (ubah sesuai kebutuhan)
    'bank' => [
        'name'   => 'BCA',
        'number' => '1234567890',
        'holder' => 'Gym Management',
    ],

    // QRIS. Isi GYM_QRIS_PAYLOAD di .env dengan teks QRIS asli merchant untuk pembayaran sungguhan.
    // Kosong = mode DEMO (QR terbentuk tapi bukan merchant asli, tidak bisa dibayar).
    'qris' => [
        'payload'     => env('GYM_QRIS_PAYLOAD'),
        'merchant'    => env('GYM_QRIS_MERCHANT', 'Gym Management'),
        'city'        => env('GYM_QRIS_CITY', 'Batam'),
        'postal_code' => env('GYM_QRIS_POSTAL', '29444'),
        'nmid'        => env('GYM_QRIS_NMID', '1234567890123'),
    ],

    // Member boleh check-in sendiri lewat halaman Check-in (false = hanya petugas)
    'self_checkin' => env('GYM_SELF_CHECKIN', true),

    // Membership dianggap "hampir habis" jika sisa hari <= angka ini
    'expiring_days' => 7,

    // Laporan tersimpan kedaluwarsa setelah N hari
    'report_retention_days' => 30,
];
