<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi bisnis aplikasi Pasar UMKM
|--------------------------------------------------------------------------
| Nilai-nilai di bawah dapat diubah melalui file .env tanpa menyentuh kode.
*/

return [

    'store' => [
        'name' => env('APP_NAME', 'Pasar UMKM'),
        'tagline' => 'Belanja produk lokal, dukung UMKM Indonesia',
        'email' => env('STORE_EMAIL', 'halo@pasarumkm.test'),
        'phone' => env('STORE_PHONE', '0812-0000-1234'),
        'address' => env('STORE_ADDRESS', 'Jl. Rajawali No. 14, Palembang, Sumatera Selatan'),
    ],

    // Ongkos kirim flat & ambang gratis ongkir (rupiah)
    'shipping' => [
        'flat' => (int) env('SHIPPING_FLAT', 15000),
        'free_min' => (int) env('SHIPPING_FREE_MIN', 250000),
    ],

    // Batas waktu pembayaran setelah pesanan diterima admin (jam)
    'payment_due_hours' => (int) env('PAYMENT_DUE_HOURS', 24),

    // Rekening tujuan transfer yang ditampilkan ke pembeli
    'bank_accounts' => [
        ['bank' => 'BCA', 'number' => '8210 1234 56', 'holder' => 'Koperasi Pasar UMKM'],
        ['bank' => 'BRI', 'number' => '0021 0100 2233 507', 'holder' => 'Koperasi Pasar UMKM'],
        ['bank' => 'Mandiri', 'number' => '113 00 9876543 2', 'holder' => 'Koperasi Pasar UMKM'],
        ['bank' => 'DANA / OVO', 'number' => '0812 0000 1234', 'holder' => 'Pasar UMKM'],
    ],

    // Video profil yang tampil di halaman beranda (YouTube)
    'hero_video' => env('HERO_VIDEO_URL', 'https://www.youtube.com/watch?v=Yd21SR_UFaU'),

    // Ambang batas monitoring resource (lihat menu Admin > Monitoring Sistem)
    'monitoring' => [
        'disk_min_free_percent' => 10,
        'db_slow_ms' => 500,
        'low_stock' => 5,
    ],
];
