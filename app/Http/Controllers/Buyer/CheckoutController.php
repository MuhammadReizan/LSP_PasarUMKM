<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $cart): View|RedirectResponse
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('warning', 'Keranjang Anda kosong. Yuk pilih produk dulu!');
        }

        return view('checkout.create', [
            'items' => $items,
            'summary' => $cart->summary($items),
            'user' => $request->user(),
        ]);
    }

    public function store(CheckoutRequest $request, CartService $cart, OrderService $orders): RedirectResponse
    {
        $order = $orders->checkout($request->user(), $cart->items(), $request->validated());

        return redirect()->route('orders.show', $order)
            ->with('success', "Pesanan {$order->code} berhasil dibuat dan menunggu verifikasi admin.");
    }
}
