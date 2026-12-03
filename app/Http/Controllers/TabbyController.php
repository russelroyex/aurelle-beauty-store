<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\OrderService;
use App\Services\Payments\TabbyGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Tabby coming back: the customer returning from Tabby's checkout, and Tabby's webhook.
 * Both only point at a payment; what counts is what Tabby says when asked (TabbyGateway::confirm).
 */
class TabbyController extends Controller
{
    /** The customer is back from Tabby (success URL, with ?payment_id=…). */
    public function back(Request $request, string $token, TabbyGateway $tabby, OrderService $orders): RedirectResponse
    {
        $order = \App\Support\OrderAccess::find($token);
        $payment = $order->payments()->where('gateway', 'tabby')->where('reference', (string) $request->query('payment_id'))->first()
            ?? $order->payments()->where('gateway', 'tabby')->latest('id')->first();

        if ($payment) {
            try {
                if ($tabby->confirm($payment)) {
                    $orders->markPaid($order, $payment->reference);
                }
            } catch (Throwable $e) {
                // The webhook will confirm it shortly; the order page shows "awaiting payment".
                report($e);
            }
        }

        return redirect(store_route('orders.show', ['token' => $order->access_token]))->with('placed', true);
    }

    /** Tabby's webhook: authorised, closed, rejected, expired… (registered with our secret header). */
    public function webhook(Request $request, TabbyGateway $tabby, OrderService $orders): Response
    {
        $secret = (string) config('services.tabby.webhook_secret');
        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Webhook-Secret'))) {
            return response('Invalid secret', 401);
        }

        $payment = Payment::query()->where('gateway', 'tabby')->where('reference', (string) $request->input('id'))->with('order')->first();
        if (! $payment?->order) {
            return response('Ignored', 200);   // not one of ours
        }

        try {
            if ($tabby->confirm($payment)) {
                $orders->markPaid($payment->order, $payment->reference);
            }
        } catch (Throwable $e) {
            report($e);

            return response('Try again', 500);   // Tabby retries
        }

        return response('OK', 200);
    }
}
