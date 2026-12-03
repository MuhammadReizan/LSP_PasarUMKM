<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh aturan bisnis pesanan & pembayaran dipusatkan di sini.
 * Setiap perubahan dibungkus transaksi database, dan stok dikunci dengan
 * SELECT ... FOR UPDATE agar aman dari race condition ketika banyak pembeli
 * checkout produk yang sama secara bersamaan.
 */
class OrderService
{
    public function __construct(
        private CartService $cart,
        private NotificationService $notifier,
    ) {}

    /* ===================== PEMBELI ===================== */

    /**
     * @param  Collection<int, array{product: Product, quantity: int}>  $items
     */
    public function checkout(User $buyer, Collection $items, array $shipping): Order
    {
        if ($items->isEmpty()) {
            throw new BusinessException('Keranjang belanja Anda masih kosong.');
        }

        $order = DB::transaction(function () use ($buyer, $items, $shipping) {
            // Kunci baris produk agar stok tidak dibaca bersamaan oleh transaksi lain
            $products = Product::whereIn('id', $items->pluck('product.id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotal = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product']->id);
                $qty = (int) $item['quantity'];

                if (! $product || ! $product->is_active) {
                    throw new BusinessException("Produk \"{$item['product']->name}\" sudah tidak tersedia.");
                }
                if ($product->stock < $qty) {
                    throw new BusinessException("Stok \"{$product->name}\" tidak mencukupi (tersisa {$product->stock}).");
                }

                $product->decrement('stock', $qty); // reservasi stok
                $lineTotal = $product->price * $qty;
                $subtotal += $lineTotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'umkm_name' => $product->umkm_name,
                    'price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $lineTotal,
                ];
            }

            $shippingCost = $this->cart->shippingCost($subtotal);

            $order = Order::create([
                'code' => Order::generateCode(),
                'user_id' => $buyer->id,
                'status' => OrderStatus::Pending,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total' => $subtotal + $shippingCost,
                'recipient_name' => $shipping['recipient_name'],
                'recipient_phone' => $shipping['recipient_phone'],
                'shipping_address' => $shipping['shipping_address'],
                'notes' => $shipping['notes'] ?? null,
            ]);

            $order->items()->createMany($lines);

            return $order;
        });

        $this->cart->clear();

        $this->notifier->toAdmins(
            'Pesanan baru masuk',
            "{$buyer->name} membuat pesanan {$order->code} senilai ".rupiah($order->total).'.',
            route('admin.orders.show', $order),
            'info',
        );

        return $order;
    }

    public function cancelByBuyer(Order $order): void
    {
        if (! $order->canBeCancelledByBuyer()) {
            throw new BusinessException('Pesanan ini sudah tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($order) {
            $this->restoreStock($order);
            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
        });

        $this->notifier->toAdmins('Pesanan dibatalkan', "Pesanan {$order->code} dibatalkan oleh pembeli.", route('admin.orders.show', $order), 'warning');
    }

    public function submitPayment(Order $order, User $buyer, array $data, UploadedFile $proof): Payment
    {
        if ($order->isPaymentOverdue()) {
            $this->cancelExpired();
            throw new BusinessException('Batas waktu pembayaran sudah lewat, pesanan dibatalkan otomatis.');
        }

        if (! $order->canUploadPayment()) {
            throw new BusinessException('Pesanan ini tidak sedang menunggu pembayaran.');
        }

        $path = $proof->store('payments', 'public');

        $payment = DB::transaction(function () use ($order, $buyer, $data, $path) {
            $payment = $order->payments()->create([
                'user_id' => $buyer->id,
                'bank_name' => $data['bank_name'],
                'account_name' => $data['account_name'],
                'amount' => $data['amount'],
                'transfer_date' => $data['transfer_date'],
                'note' => $data['note'] ?? null,
                'proof_path' => $path,
                'status' => PaymentStatus::Pending,
            ]);

            $order->update(['status' => OrderStatus::PaymentReview]);

            return $payment;
        });

        $this->notifier->toAdmins(
            'Konfirmasi pembayaran baru',
            "{$buyer->name} mengunggah bukti transfer untuk {$order->code} (".rupiah($payment->amount).').',
            route('admin.payments.index', ['status' => 'pending']),
            'info',
        );

        return $payment;
    }

    /* ===================== ADMIN ===================== */

    public function approve(Order $order, User $admin): void
    {
        $this->ensureStatus($order, OrderStatus::Pending);

        $order->update([
            'status' => OrderStatus::AwaitingPayment,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'payment_due_at' => now()->addHours(config('umkm.payment_due_hours')),
            'rejection_reason' => null,
        ]);

        $this->notifier->toUser(
            $order->user,
            'Pesanan diterima',
            "Pesanan {$order->code} diterima. Silakan bayar ".rupiah($order->total).' sebelum '.$order->payment_due_at->translatedFormat('d M Y H:i').'.',
            route('orders.show', $order),
            'success',
        );
    }

    public function reject(Order $order, User $admin, string $reason): void
    {
        $this->ensureStatus($order, OrderStatus::Pending);

        DB::transaction(function () use ($order, $admin, $reason) {
            $this->restoreStock($order);
            $order->update([
                'status' => OrderStatus::Rejected,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);
        });

        $this->notifier->toUser($order->user, 'Pesanan ditolak', "Pesanan {$order->code} ditolak: {$reason}", route('orders.show', $order), 'danger');
    }

    public function approvePayment(Payment $payment, User $admin): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw new BusinessException('Pembayaran ini sudah diverifikasi sebelumnya.');
        }

        $order = $payment->order;
        $this->ensureStatus($order, OrderStatus::PaymentReview);

        DB::transaction(function () use ($payment, $order, $admin) {
            $payment->update(['status' => PaymentStatus::Approved, 'verified_by' => $admin->id, 'verified_at' => now(), 'rejection_reason' => null]);
            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

            foreach ($order->items as $item) {
                Product::withTrashed()->whereKey($item->product_id)->increment('sold_count', $item->quantity);
            }
        });

        $this->notifier->toUser($order->user, 'Pembayaran diterima', "Pembayaran untuk {$order->code} telah kami terima. Pesanan sedang diproses UMKM.", route('orders.show', $order), 'success');
    }

    public function rejectPayment(Payment $payment, User $admin, string $reason): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw new BusinessException('Pembayaran ini sudah diverifikasi sebelumnya.');
        }

        $order = $payment->order;
        $this->ensureStatus($order, OrderStatus::PaymentReview);

        DB::transaction(function () use ($payment, $order, $admin, $reason) {
            $payment->update(['status' => PaymentStatus::Rejected, 'verified_by' => $admin->id, 'verified_at' => now(), 'rejection_reason' => $reason]);
            // kembalikan ke "menunggu pembayaran" agar pembeli dapat mengunggah ulang bukti
            $order->update([
                'status' => OrderStatus::AwaitingPayment,
                'payment_due_at' => now()->addHours(config('umkm.payment_due_hours')),
            ]);
        });

        $this->notifier->toUser($order->user, 'Bukti pembayaran ditolak', "Bukti transfer {$order->code} ditolak: {$reason}. Silakan unggah ulang.", route('orders.show', $order), 'danger');
    }

    public function ship(Order $order, ?string $trackingNumber): void
    {
        $this->ensureStatus($order, OrderStatus::Paid);
        $order->update(['status' => OrderStatus::Shipped, 'shipped_at' => now(), 'tracking_number' => $trackingNumber]);

        $resi = $trackingNumber ? " Nomor resi: {$trackingNumber}." : '';
        $this->notifier->toUser($order->user, 'Pesanan dikirim', "Pesanan {$order->code} sedang dikirim.{$resi}", route('orders.show', $order), 'info');
    }

    public function complete(Order $order): void
    {
        $this->ensureStatus($order, OrderStatus::Shipped);
        $order->update(['status' => OrderStatus::Completed, 'completed_at' => now()]);

        $this->notifier->toUser($order->user, 'Pesanan selesai', "Pesanan {$order->code} telah selesai. Terima kasih telah mendukung UMKM!", route('orders.show', $order), 'success');
    }

    /** Membatalkan pesanan yang melewati batas waktu pembayaran (dipanggil scheduler). */
    public function cancelExpired(): int
    {
        $expired = Order::where('status', OrderStatus::AwaitingPayment)
            ->where('payment_due_at', '<', now())
            ->get();

        foreach ($expired as $order) {
            DB::transaction(function () use ($order) {
                $this->restoreStock($order);
                $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'rejection_reason' => 'Melewati batas waktu pembayaran.']);
            });
            $this->notifier->toUser($order->user, 'Pesanan dibatalkan otomatis', "Pesanan {$order->code} dibatalkan karena melewati batas waktu pembayaran.", route('orders.show', $order), 'warning');
        }

        return $expired->count();
    }

    /* ===================== Internal ===================== */

    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_id) {
                Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
            }
        }
    }

    private function ensureStatus(Order $order, OrderStatus $expected): void
    {
        if ($order->status !== $expected) {
            throw new BusinessException("Aksi tidak valid: status pesanan saat ini \"{$order->status->label()}\".");
        }
    }
}
