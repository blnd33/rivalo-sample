<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Support\SellerContext;

/**
 * Orders are placed by customers and changed only through OrderService actions. In the Seller Hub,
 * a shop that delivers its own orders sees the orders it hands over, with the customer's contact
 * details the customer agreed to share (D22). Shops whose stock RIVALO sells see no orders here.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        if ($seller = SellerContext::current()) {
            return $seller->deliversOwnOrders() || Order::where('seller_id', $seller->id)->exists();
        }

        return $user->can('store.manage');
    }

    public function view(User $user, Order $order): bool
    {
        if ($seller = SellerContext::current()) {
            return $order->seller_id === $seller->id;
        }

        return $user->can('store.manage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Order $order): bool
    {
        return false;
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }
}
