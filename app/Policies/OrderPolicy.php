<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Determine whether the user can view any orders in admin.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    /**
     * Determine whether the user can view a specific order.
     */
    public function view(User $user, Order $order): bool
    {
        if ($user->isAdmin() && $user->isActive()) {
            return true;
        }

        return (int) $order->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can update the order status.
     */
    public function update(User $user, Order $order): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    /**
     * Determine whether the user can cancel the order.
     */
    public function cancel(User $user, Order $order): bool
    {
        if ($user->isAdmin() && $user->isActive()) {
            return true;
        }

        return (int) $order->user_id === (int) $user->id;
    }
}
