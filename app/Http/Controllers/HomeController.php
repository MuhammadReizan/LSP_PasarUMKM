<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        // Statistik di-cache 10 menit agar beranda tetap ringan saat ramai pengunjung.
        // Sengaja TIDAK pakai Cache::remember() biasa: kalau nilai di cache menunjukkan
        // 0 produk (misalnya ter-cache sesaat sebelum "migrate:fresh --seed" selesai
        // mengisi data), kita hitung ulang dan tidak menyimpan hasil kosong itu ke cache
        // lagi — supaya statistik tidak "membeku" di angka nol sampai cache kedaluwarsa.
        $stats = Cache::get('home.stats');

        if (! $stats || $stats['products'] === 0) {
            $stats = [
                'products' => Product::active()->count(),
                'umkm' => Product::active()->distinct('umkm_name')->count('umkm_name'),
                'buyers' => User::buyers()->where('status', AccountStatus::Approved)->count(),
                'orders' => Order::whereIn('status', OrderStatus::revenueStatuses())->count(),
            ];

            if ($stats['products'] > 0) {
                Cache::put('home.stats', $stats, 600);
            }
        }

        return view('home', [
            'stats' => $stats,
            'categories' => Category::withCount(['products' => fn ($q) => $q->active()])->orderBy('name')->get(),
            // unggulan didahulukan, sisa slot diisi produk terbaru agar grid selalu penuh
            'featured' => Product::with('category')->active()->orderByDesc('is_featured')->latest()->take(8)->get(),
            'bestSellers' => Product::with('category')->active()->orderByDesc('sold_count')->take(4)->get(),
            'announcements' => Announcement::published()->ordered()->take(3)->get(),
        ]);
    }
}
