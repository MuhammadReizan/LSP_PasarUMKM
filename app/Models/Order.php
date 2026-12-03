<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'code', 'user_id', 'status', 'subtotal', 'shipping_cost', 'total',
    'recipient_name', 'recipient_phone', 'shipping_address', 'notes', 'rejection_reason',
    'tracking_number', 'verified_by', 'verified_at', 'payment_due_at', 'paid_at',
    'shipped_at', 'completed_at', 'cancelled_at',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'verified_at' => 'datetime',
            'payment_due_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /* ---------- Relasi ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /* ---------- Aturan bisnis ---------- */

    public function canBeCancelledByBuyer(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true);
    }

    public function canUploadPayment(): bool
    {
        return $this->status === OrderStatus::AwaitingPayment && ! $this->isPaymentOverdue();
    }

    public function isPaymentOverdue(): bool
    {
        return $this->status === OrderStatus::AwaitingPayment
            && $this->payment_due_at !== null
            && $this->payment_due_at->isPast();
    }

    /** Invoice hanya tersedia untuk pesanan yang sudah lunas. */
    public function hasInvoice(): bool
    {
        return in_array($this->status, OrderStatus::revenueStatuses(), true);
    }

    public function hasPendingPayment(): bool
    {
        return $this->payments()->where('status', PaymentStatus::Pending)->exists();
    }

    public function totalItems(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /* ---------- Scope ---------- */

    public function scopeStatus(Builder $query, ?string $status): void
    {
        $query->when($status, fn (Builder $q) => $q->where('status', $status));
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $q) => $q->where(function (Builder $q) use ($term) {
            $q->where('code', 'like', "%{$term}%")
                ->orWhere('recipient_name', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }));
    }
}
