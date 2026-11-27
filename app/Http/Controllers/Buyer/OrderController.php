<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $orders = $user->orders()
            ->with(['items.product'])
            ->status($request->status)
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $counts = $user->orders()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('orders.index', compact('orders', 'counts'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items.product', 'payments.verifier']);

        return view('orders.show', [
            'order' => $order,
            'banks' => config('umkm.bank_accounts'),
        ]);
    }

    /** Endpoint ringan untuk polling status (halaman detail auto-refresh saat status berubah). */
    public function status(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        return response()->json([
            'status' => $order->status->value,
            'label' => $order->status->label(),
            'updated_at' => $order->updated_at->toIso8601String(),
        ]);
    }

    public function cancel(Order $order, OrderService $orders): RedirectResponse
    {
        Gate::authorize('cancel', $order);
        $orders->cancelByBuyer($order);

        return back()->with('success', "Pesanan {$order->code} berhasil dibatalkan.");
    }

    public function pay(PaymentRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        Gate::authorize('pay', $order);

        $orders->submitPayment($order, $request->user(), $request->validated(), $request->file('proof'));

        return back()->with('success', 'Bukti pembayaran berhasil dikirim. Admin akan memverifikasinya segera.');
    }

    public function invoice(Order $order): View
    {
        Gate::authorize('view', $order);
        abort_if(in_array($order->status, [OrderStatus::Pending, OrderStatus::Rejected, OrderStatus::Cancelled], true), 404);

        return view('orders.invoice', ['order' => $order->load('items', 'user', 'payments')]);
    }
}
