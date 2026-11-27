<?php

use App\Services\OrderService;
use App\Services\SystemHealthService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Perintah artisan & penjadwalan (jalankan: php artisan schedule:work)
|--------------------------------------------------------------------------
*/

Artisan::command('umkm:cancel-expired', function (OrderService $orders) {
    $count = $orders->cancelExpired();
    $this->info("{$count} pesanan kedaluwarsa dibatalkan & stok dikembalikan.");
})->purpose('Membatalkan pesanan yang melewati batas waktu pembayaran');

Artisan::command('umkm:health-check', function (SystemHealthService $health) {
    $rows = collect($health->checks())->map(fn ($c) => [$c['label'], strtoupper($c['status']), $c['value'], $c['detail']]);
    $this->table(['Komponen', 'Status', 'Nilai', 'Keterangan'], $rows);

    $problems = $health->recordProblems();
    $problems
        ? $this->warn(count($problems).' masalah dicatat sebagai alert di dashboard admin.')
        : $this->info('Semua komponen sehat.');
})->purpose('Memeriksa resource aplikasi dan mencatat alert bila bermasalah');

Schedule::command('umkm:cancel-expired')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('umkm:health-check')->everyTenMinutes()->withoutOverlapping();
