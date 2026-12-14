<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isCustomer() && $user->hasPermissionTo('orders.view_own');
    }

    public function view(User $user, Order $order): Response
    {
        return $order->user_id === $user->id && $user->is_active && $user->hasPermissionTo('orders.view_own')
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function cancel(User $user, Order $order): Response
    {
        return $order->user_id === $user->id && $user->is_active && $user->hasPermissionTo('orders.cancel_own')
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
