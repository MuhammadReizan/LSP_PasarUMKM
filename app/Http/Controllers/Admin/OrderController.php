<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Use case admin: Memverifikasi pemesanan produk (menerima / menolak),
 * dilanjutkan pengelolaan pengiriman hingga selesai.
 */
class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): View
    {
        $this->orders->cancelExpired();

        $orders = Order::with(['user', 'items'])
            ->status($request->status)
            ->search($request->q)
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $counts = Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.orders.index', compact('orders', 'counts'));
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items.product', 'payments.verifier', 'verifier']);

        return view('admin.orders.show', compact('order'));
    }

    public function approve(Request $request, Order $order): RedirectResponse
    {
        $this->orders->approve($order, $request->user());

        return back()->with('success', "Pesanan {$order->code} diterima. Pembeli diminta melakukan pembayaran.");
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'alasan penolakan']);
        $this->orders->reject($order, $request->user(), $data['reason']);

        return back()->with('success', "Pesanan {$order->code} ditolak dan stok dikembalikan.");
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['tracking_number' => ['nullable', 'string', 'max:60']]);
        $this->orders->ship($order, $data['tracking_number'] ?? null);

        return back()->with('success', "Pesanan {$order->code} ditandai sedang dikirim.");
    }

    public function complete(Order $order): RedirectResponse
    {
        $this->orders->complete($order);

        return back()->with('success', "Pesanan {$order->code} selesai.");
    }

    /** Ekspor laporan pesanan ke CSV (dapat dibuka di Excel). */
    public function export(Request $request): StreamedResponse
    {
        $filename = 'laporan-pesanan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Tanggal', 'Pembeli', 'Email', 'Jumlah Item', 'Subtotal', 'Ongkir', 'Total', 'Status'], ';');

            Order::with(['user', 'items'])
                ->status($request->status)
                ->search($request->q)
                ->latest()
                ->chunk(200, function ($orders) use ($out) {
                    foreach ($orders as $order) {
                        fputcsv($out, [
                            $order->code,
                            $order->created_at->format('Y-m-d H:i'),
                            $order->user->name,
                            $order->user->email,
                            $order->items->sum('quantity'),
                            $order->subtotal,
                            $order->shipping_cost,
                            $order->total,
                            $order->status->label(),
                        ], ';');
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
