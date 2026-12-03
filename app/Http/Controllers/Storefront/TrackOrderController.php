<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Where is my order?": the order number and the e-mail used at checkout show the order's
 * progress, with a link to its page. Both must match, so numbers cannot be guessed.
 */
class TrackOrderController extends Controller
{
    public function show(): View
    {
        return view('storefront.track-order', ['order' => null]);
    }

    public function lookup(Request $request): View
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [], ['number' => __('store.track.number'), 'email' => __('store.auth.email')]);

        $order = Order::query()
            ->where('number', mb_strtoupper(trim($data['number'])))
            ->where('email', mb_strtolower(trim($data['email'])))
            ->with('items')
            ->first();

        // Number + email of the order identify it (rate limited: 10 tries a minute). A signed-in
        // customer additionally only finds their own orders.
        if ($order && $order->user_id !== null && auth('web')->check() && $order->user_id !== auth('web')->id()) {
            $order = null;
        }

        return view('storefront.track-order', [
            'order' => $order,
            'notFound' => $order === null,
        ]);
    }
}
