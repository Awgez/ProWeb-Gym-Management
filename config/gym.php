<?php

return [
    // Info rekening yang tampil di halaman pembayaran member (ubah sesuai kebutuhan)
    'bank' => [
        'name'   => 'BCA',
        'number' => '1234567890',
        'holder' => 'Gym Management',
    ],

    // Membership dianggap "hampir habis" jika sisa hari <= angka ini
    'expiring_days' => 7,

    // Laporan tersimpan kedaluwarsa setelah N hari
    'report_retention_days' => 30,
];
