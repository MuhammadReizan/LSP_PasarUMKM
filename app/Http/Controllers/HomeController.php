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
        // statistik di-cache 10 menit agar beranda tetap ringan saat ramai pengunjung
        $stats = Cache::remember('home.stats', 600, fn () => [
            'products' => Product::active()->count(),
            'umkm' => Product::active()->distinct('umkm_name')->count('umkm_name'),
            'buyers' => User::buyers()->where('status', AccountStatus::Approved)->count(),
            'orders' => Order::whereIn('status', OrderStatus::revenueStatuses())->count(),
        ]);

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
