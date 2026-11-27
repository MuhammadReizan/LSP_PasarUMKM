<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja disimpan di session dengan format [product_id => quantity].
 * Harga & stok selalu dibaca ulang dari database agar tidak bisa dimanipulasi.
 */
class CartService
{
    private const KEY = 'cart';

    public function raw(): array
    {
        return session(self::KEY, []);
    }

    public function add(Product $product, int $quantity = 1): int
    {
        $cart = $this->raw();
        $newQty = min(($cart[$product->id] ?? 0) + $quantity, $product->stock);
        $cart[$product->id] = max($newQty, 1);
        session([self::KEY => $cart]);

        return $cart[$product->id];
    }

    public function update(Product $product, int $quantity): void
    {
        $cart = $this->raw();

        if ($quantity <= 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = min($quantity, $product->stock);
        }

        session([self::KEY => $cart]);
    }

    public function remove(int $productId): void
    {
        $cart = $this->raw();
        unset($cart[$productId]);
        session([self::KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /**
     * Daftar item lengkap dengan model produk. Produk yang sudah nonaktif/terhapus
     * otomatis dibuang, dan kuantitas disesuaikan dengan stok terbaru.
     *
     * @return Collection<int, array{product: Product, quantity: int, subtotal: int}>
     */
    public function items(): Collection
    {
        $cart = $this->raw();

        if (empty($cart)) {
            return collect();
        }

        $products = Product::with('category')->active()->whereIn('id', array_keys($cart))->get()->keyBy('id');
        $cleaned = [];

        $items = collect($cart)->map(function ($qty, $id) use ($products, &$cleaned) {
            $product = $products->get($id);
            if (! $product || $product->stock < 1) {
                return null;
            }
            $qty = min($qty, $product->stock);
            $cleaned[$id] = $qty;

            return [
                'product' => $product,
                'quantity' => $qty,
                'subtotal' => $product->price * $qty,
            ];
        })->filter()->values();

        if ($cleaned !== $cart) {
            session([self::KEY => $cleaned]);
        }

        return $items;
    }

    public function summary(?Collection $items = null): array
    {
        $items ??= $this->items();
        $subtotal = (int) $items->sum('subtotal');
        $shipping = $this->shippingCost($subtotal);

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'free_shipping_gap' => max(config('umkm.shipping.free_min') - $subtotal, 0),
        ];
    }

    public function shippingCost(int $subtotal): int
    {
        if ($subtotal <= 0 || $subtotal >= config('umkm.shipping.free_min')) {
            return 0;
        }

        return (int) config('umkm.shipping.flat');
    }
}
