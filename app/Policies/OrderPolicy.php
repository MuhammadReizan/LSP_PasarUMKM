<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Pembeli hanya boleh mengakses pesanan miliknya sendiri; admin boleh semua.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->user_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->canBeCancelledByBuyer();
    }

    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }
}
