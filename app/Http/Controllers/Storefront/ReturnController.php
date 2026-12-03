<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\Returns\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function create(string $token, ReturnService $returns): View|RedirectResponse
    {
        $order = $this->order($token);

        if (! $returns->canRequest($order)) {
            return redirect(store_route('orders.show', ['token' => $token]));
        }

        return view('storefront.returns.create', ['order' => $order, 'returnable' => $returns->returnable($order), 'days' => $returns->windowDays()]);
    }

    public function store(Request $request, string $token, ReturnService $returns): RedirectResponse
    {
        $order = $this->order($token);
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'resolution' => ['required', Rule::in(['refund', 'exchange'])],
            'reason' => ['required', Rule::in(ReturnRequest::REASONS)],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['reason' => __('store.returns.reason'), 'resolution' => __('store.returns.resolution')]);

        $return = $returns->request($order, $data['items'], $data['resolution'], $data['reason'], $data['note'] ?? null);

        return redirect(store_route('orders.show', ['token' => $token]))->with('store_toast', __('store.returns.sent', ['number' => $return->number]));
    }

    private function order(string $token): Order
    {
        abort_unless(strlen($token) >= 40, 404);

        $order = \App\Support\OrderAccess::find($token)->load('items');
        // The 48-character token is the key for guest orders. On top of that: if the order
        // belongs to a customer account, only that customer may open it while signed in.
        abort_if(
            $order->user_id !== null && auth('web')->check() && $order->user_id !== auth('web')->id(),
            403,
        );

        return $order;
    }
}
