<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(): View
    {
        $items = $this->cart->items();

        return view('cart.index', [
            'items' => $items,
            'summary' => $this->cart->summary($items),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:999']]);

        if (! $product->is_active || ! $product->isInStock()) {
            return $this->respond($request, false, 'Maaf, produk ini sedang tidak tersedia.');
        }

        $qty = $this->cart->add($product, $data['quantity'] ?? 1);
        $message = "{$product->name} ditambahkan ke keranjang".($qty >= $product->stock ? ' (maksimal stok tercapai).' : '.');

        if ($request->input('buy_now')) {
            return redirect()->route('checkout.create');
        }

        return $this->respond($request, true, $message);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:999']]);
        $this->cart->update($product, $data['quantity']);

        $note = $data['quantity'] > $product->stock ? " Jumlah disesuaikan dengan stok tersedia ({$product->stock})." : '';

        return back()->with($note ? 'warning' : 'success', 'Keranjang diperbarui.'.$note);
    }

    public function destroy(int $productId): RedirectResponse
    {
        $this->cart->remove($productId);

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }

    private function respond(Request $request, bool $ok, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'count' => $this->cart->count()], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
