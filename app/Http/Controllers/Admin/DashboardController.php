<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SystemAlert;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SystemHealthService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SystemHealthService $health, OrderService $orders): View
    {
        $orders->cancelExpired();

        $revenueStatuses = array_map(fn ($s) => $s->value, OrderStatus::revenueStatuses());

        // Omzet 14 hari terakhir untuk grafik (Chart.js)
        $start = now()->subDays(13)->startOfDay();
        $daily = Order::whereIn('status', $revenueStatuses)
            ->where('paid_at', '>=', $start)
            ->selectRaw('DATE(paid_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $chart = collect(range(0, 13))->map(function ($i) use ($start, $daily) {
            $date = $start->copy()->addDays($i);
            $row = $daily->get($date->toDateString());

            return [
                'label' => $date->translatedFormat('d M'),
                'revenue' => (int) ($row->revenue ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
        });

        $statusBreakdown = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $checks = $health->checks();

        return view('admin.dashboard', [
            'stats' => [
                'revenue' => (int) Order::whereIn('status', $revenueStatuses)->sum('total'),
                'revenue_month' => (int) Order::whereIn('status', $revenueStatuses)->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
                'orders' => Order::count(),
                'buyers' => User::buyers()->where('status', AccountStatus::Approved)->count(),
                'products' => Product::active()->count(),
            ],
            'pending' => [
                'registrations' => User::buyers()->where('status', AccountStatus::Pending)->count(),
                'orders' => Order::where('status', OrderStatus::Pending)->count(),
                'payments' => Payment::where('status', PaymentStatus::Pending)->count(),
                'ship' => Order::where('status', OrderStatus::Paid)->count(),
            ],
            'chart' => $chart,
            'statusBreakdown' => collect(OrderStatus::cases())->map(fn ($s) => [
                'label' => $s->label(),
                'color' => $s->color(),
                'total' => (int) ($statusBreakdown[$s->value] ?? 0),
            ])->filter(fn ($s) => $s['total'] > 0)->values(),
            'topProducts' => OrderItem::query()
                ->whereHas('order', fn ($q) => $q->whereIn('status', $revenueStatuses))
                ->select('product_name', 'umkm_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(subtotal) as revenue'))
                ->groupBy('product_name', 'umkm_name')
                ->orderByDesc('qty')
                ->take(5)
                ->get(),
            'latestOrders' => Order::with('user')->latest()->take(6)->get(),
            'lowStock' => Product::active()->where('stock', '<=', config('umkm.monitoring.low_stock'))->orderBy('stock')->take(5)->get(),
            'alerts' => SystemAlert::unresolved()->latest('updated_at')->take(3)->get(),
            'health' => $checks,
            'overall' => $health->overall($checks),
            'greeting' => $this->greeting(now()),
        ]);
    }

    private function greeting(Carbon $now): string
    {
        return match (true) {
            $now->hour < 11 => 'Selamat pagi',
            $now->hour < 15 => 'Selamat siang',
            $now->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
