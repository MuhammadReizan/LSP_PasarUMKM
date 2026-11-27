<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SystemAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Memantau resource yang digunakan aplikasi (unit J.620100.045.01):
 * koneksi & latensi database, ruang disk, memori PHP, cache, storage, antrean.
 *
 * Setiap check mengembalikan: ['label', 'status' => ok|warning|error, 'value', 'detail']
 */
class SystemHealthService
{
    public function checks(): array
    {
        return [
            'database' => $this->database(),
            'disk' => $this->disk(),
            'memory' => $this->memory(),
            'storage' => $this->storage(),
            'cache' => $this->cache(),
            'queue' => $this->queue(),
            'stock' => $this->stock(),
        ];
    }

    public function overall(array $checks): string
    {
        $statuses = array_column($checks, 'status');

        return in_array('error', $statuses, true) ? 'error' : (in_array('warning', $statuses, true) ? 'warning' : 'ok');
    }

    public function environment(): array
    {
        return [
            'PHP' => PHP_VERSION,
            'Laravel' => app()->version(),
            'Database' => $this->safe(fn () => DB::connection()->getDriverName().' '.DB::selectOne('select version() as v')->v, 'tidak terhubung'),
            'Environment' => app()->environment(),
            'Debug mode' => config('app.debug') ? 'aktif' : 'nonaktif',
            'Zona waktu' => config('app.timezone'),
            'Server' => php_uname('s').' '.php_uname('r'),
        ];
    }

    /**
     * Dijalankan scheduler (php artisan umkm:health-check). Masalah yang ditemukan
     * dicatat sebagai SystemAlert sehingga admin menerima alert di dashboard.
     */
    public function recordProblems(): array
    {
        $problems = [];

        foreach ($this->checks() as $key => $check) {
            if ($check['status'] === 'ok' || $key === 'stock') {
                continue;
            }
            $problems[] = $check;
            $this->safe(fn () => SystemAlert::capture(
                new \RuntimeException("[Monitoring] {$check['label']}: {$check['detail']}"),
                $check['status'] === 'error' ? 'critical' : 'warning',
            ));
        }

        return $problems;
    }

    private function database(): array
    {
        try {
            $start = microtime(true);
            DB::select('select 1');
            $ms = round((microtime(true) - $start) * 1000, 1);
            $slow = $ms > config('umkm.monitoring.db_slow_ms');

            return $this->result('Database MySQL', $slow ? 'warning' : 'ok', "{$ms} ms", $slow ? 'Respons database lambat.' : 'Terhubung & responsif.');
        } catch (Throwable $e) {
            return $this->result('Database MySQL', 'error', 'down', 'Tidak dapat terhubung: '.$e->getMessage());
        }
    }

    private function disk(): array
    {
        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());

        if (! $free || ! $total) {
            return $this->result('Ruang Disk', 'warning', '-', 'Informasi disk tidak tersedia.');
        }

        $percent = round($free / $total * 100, 1);
        $status = $percent < config('umkm.monitoring.disk_min_free_percent') ? 'error' : ($percent < 20 ? 'warning' : 'ok');

        return $this->result('Ruang Disk', $status, "{$percent}% bebas", $this->bytes($free).' bebas dari '.$this->bytes($total), $percent);
    }

    private function memory(): array
    {
        $usage = memory_get_usage(true);
        $peak = memory_get_peak_usage(true);
        $limit = $this->toBytes(ini_get('memory_limit'));
        $percent = $limit > 0 ? round($peak / $limit * 100, 1) : 0;

        return $this->result(
            'Memori PHP',
            $percent > 80 ? 'warning' : 'ok',
            $this->bytes($usage),
            'Puncak '.$this->bytes($peak).' dari limit '.ini_get('memory_limit'),
            $percent,
        );
    }

    private function storage(): array
    {
        $writable = is_writable(storage_path('app/public')) && is_writable(storage_path('logs'));
        $linked = file_exists(public_path('storage'));
        $size = $this->safe(fn () => collect(Storage::disk('public')->allFiles())->sum(fn ($f) => Storage::disk('public')->size($f)), 0);

        $status = ! $writable ? 'error' : (! $linked ? 'warning' : 'ok');
        $detail = ! $writable ? 'Folder storage tidak dapat ditulis.' : (! $linked ? 'Jalankan php artisan storage:link.' : 'Media tersimpan: '.$this->bytes($size));

        return $this->result('Storage Media', $status, $this->bytes($size), $detail);
    }

    private function cache(): array
    {
        try {
            Cache::put('health_check', 'ok', 10);
            $ok = Cache::get('health_check') === 'ok';

            return $this->result('Cache ('.config('cache.default').')', $ok ? 'ok' : 'warning', $ok ? 'aktif' : 'gagal', $ok ? 'Baca/tulis cache berhasil.' : 'Cache tidak menyimpan data.');
        } catch (Throwable $e) {
            return $this->result('Cache', 'error', 'error', $e->getMessage());
        }
    }

    private function queue(): array
    {
        try {
            $pending = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();

            return $this->result('Antrean (Queue)', $failed > 0 ? 'warning' : 'ok', "{$pending} antre", "{$failed} job gagal");
        } catch (Throwable $e) {
            return $this->result('Antrean (Queue)', 'warning', '-', 'Tabel antrean tidak tersedia.');
        }
    }

    private function stock(): array
    {
        $low = $this->safe(fn () => Product::active()->where('stock', '<=', config('umkm.monitoring.low_stock'))->count(), 0);

        return $this->result('Stok Menipis', $low > 0 ? 'warning' : 'ok', "{$low} produk", $low > 0 ? 'Segera lakukan restock.' : 'Semua stok aman.');
    }

    private function result(string $label, string $status, string $value, string $detail, ?float $percent = null): array
    {
        return compact('label', 'status', 'value', 'detail', 'percent');
    }

    private function safe(callable $callback, mixed $default = null): mixed
    {
        try {
            return $callback();
        } catch (Throwable) {
            return $default;
        }
    }

    private function bytes(float|int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1).' '.$units[$i];
    }

    private function toBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '-1') {
            return -1;
        }
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
