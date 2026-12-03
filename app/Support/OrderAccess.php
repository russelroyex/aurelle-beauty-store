<?php

namespace App\Support;

use App\Models\Order;

/**
 * The one way to an order page. An order is opened by its long random token (sent in the
 * confirmation email), so guests can see their order without an account; an order that belongs
 * to a customer opens only for that customer while someone is signed in.
 *
 * Views link with OrderAccess::url($order); controllers open with OrderAccess::find($token).
 */
final class OrderAccess
{
    /** The private address of an order's page (or of one of its sub-pages: invoice, return, pay). */
    public static function url(Order $order, string $page = 'orders.show'): string
    {
        return store_route($page, ['token' => $order->access_token]);
    }

    /** The order for a token, or 404 / 403. */
    public static function find(string $token): Order
    {
        abort_unless(strlen($token) >= 40, 404);

        $order = Order::query()->where('access_token', $token)->firstOrFail();
        abort_if($order->user_id !== null && auth('web')->check() && $order->user_id !== auth('web')->id(), 403);

        return $order;
    }
}
