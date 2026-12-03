<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\OrderService;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/** PayPal coming back: the customer returning after approving, and PayPal's webhook. */
class PayPalController extends Controller
{
    /** Back from PayPal (?token=<PayPal order id>): capture, then show the order. */
    public function back(Request $request, string $token, PayPalGateway $paypal, OrderService $orders): RedirectResponse
    {
        $order = \App\Support\OrderAccess::find($token);
        $payment = $order->payments()->where('gateway', 'paypal')->where('reference', (string) $request->query('token'))->first()
            ?? $order->payments()->where('gateway', 'paypal')->latest('id')->first();

        if ($payment) {
            try {
                if ($paypal->capture($payment)) {
                    $orders->markPaid($order, $payment->reference);
                }
            } catch (Throwable $e) {
                // The webhook will confirm it; the order page shows "awaiting payment" meanwhile.
                report($e);
            }
        }

        return redirect(store_route('orders.show', ['token' => $order->access_token]))->with('placed', true);
    }

    /** PayPal's webhook: the order approved or the capture completed. Signature checked with PayPal. */
    public function webhook(Request $request, PayPalGateway $paypal, OrderService $orders): Response
    {
        if (! $paypal->verifyWebhook($request)) {
            return response('Invalid signature', 401);
        }

        $resource = (array) $request->input('resource', []);
        $id = $resource['supplementary_data']['related_ids']['order_id'] ?? $resource['id'] ?? null;
        $payment = $id ? Payment::query()->where('gateway', 'paypal')->where('reference', (string) $id)->with('order')->first() : null;
        if (! $payment?->order) {
            return response('Ignored', 200);
        }

        try {
            if ($paypal->capture($payment)) {
                $orders->markPaid($payment->order, $payment->reference);
            }
        } catch (Throwable $e) {
            report($e);

            return response('Try again', 500);
        }

        return response('OK', 200);
    }
}
