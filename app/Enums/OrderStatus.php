<?php

namespace App\Enums;

/**
 * Siklus hidup pesanan:
 *
 *   pending ──(admin terima)──> awaiting_payment ──(pembeli upload bukti)──> payment_review
 *      │                              ▲                                          │
 *      ├─(admin tolak)─> rejected     └──────────(admin tolak bukti)─────────────┤
 *      └─(pembeli batal)─> cancelled                                             │
 *                                                       (admin terima bukti) ────┘
 *                                                               ▼
 *                                         paid ──(dikirim)──> shipped ──(selesai)──> completed
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting_payment';
    case PaymentReview = 'payment_review';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Verifikasi',
            self::AwaitingPayment => 'Menunggu Pembayaran',
            self::PaymentReview => 'Verifikasi Pembayaran',
            self::Paid => 'Diproses',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Pending => 'Pesanan sedang diperiksa admin (ketersediaan stok & alamat).',
            self::AwaitingPayment => 'Pesanan diterima. Silakan transfer lalu unggah bukti pembayaran.',
            self::PaymentReview => 'Bukti pembayaran sedang diverifikasi admin.',
            self::Paid => 'Pembayaran diterima. Pesanan sedang dikemas oleh UMKM.',
            self::Shipped => 'Pesanan dalam perjalanan ke alamat Anda.',
            self::Completed => 'Pesanan telah selesai. Terima kasih telah mendukung UMKM!',
            self::Rejected => 'Pesanan ditolak oleh admin.',
            self::Cancelled => 'Pesanan dibatalkan.',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::AwaitingPayment => 'sky',
            self::PaymentReview => 'violet',
            self::Paid => 'indigo',
            self::Shipped => 'cyan',
            self::Completed => 'emerald',
            self::Rejected, self::Cancelled => 'rose',
        };
    }

    /** Status yang sudah final (tidak bisa berubah lagi). */
    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Rejected, self::Cancelled], true);
    }

    /** Status yang dianggap sebagai penjualan sah (dipakai untuk laporan omzet). */
    public static function revenueStatuses(): array
    {
        return [self::Paid, self::Shipped, self::Completed];
    }

    /** Urutan langkah untuk timeline progres di halaman detail. */
    public static function timeline(): array
    {
        return [self::Pending, self::AwaitingPayment, self::PaymentReview, self::Paid, self::Shipped, self::Completed];
    }

    public function step(): int
    {
        $index = array_search($this, self::timeline(), true);

        return $index === false ? -1 : $index;
    }
}
