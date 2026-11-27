<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Use case admin: Memverifikasi pembayaran (menerima / menolak).
 */
class PaymentController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): View
    {
        $status = $request->input('status', 'pending');

        $payments = Payment::with(['order', 'user', 'verifier'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->q, fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->where('account_name', 'like', "%{$term}%")
                    ->orWhereHas('order', fn ($o) => $o->where('code', 'like', "%{$term}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"));
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = Payment::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.payments.index', compact('payments', 'counts', 'status'));
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        $this->orders->approvePayment($payment, $request->user());

        return back()->with('success', "Pembayaran {$payment->order->code} diterima. Pesanan masuk tahap diproses.");
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'alasan penolakan']);
        $this->orders->rejectPayment($payment, $request->user(), $data['reason']);

        return back()->with('success', "Pembayaran {$payment->order->code} ditolak. Pembeli diminta mengunggah ulang.");
    }
}
