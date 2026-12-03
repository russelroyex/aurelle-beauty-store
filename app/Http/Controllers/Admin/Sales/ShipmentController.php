<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Services\Orders\FulfillmentService;
use App\Services\Shipping\AramexCarrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Booking a courier shipment for an order, and reprinting its label.
 *
 * Aramex or UPS is asked for a waybill; what comes back is stored on the fulfilment, so the
 * order screen can show the tracking number and a link to the label without anyone signing
 * into the courier's site. UPS labels are kept in storage/app/private/labels.
 */
class ShipmentController extends AdminController
{
    public function store(Request $request, Order $order, AramexCarrier $aramex, FulfillmentService $fulfillments): RedirectResponse
    {
        if ($request->input('carrier') === 'ups') {
            return $this->ups($request, $order, $fulfillments);
        }

        $data = $request->validate([
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:500'],
            'pieces' => ['nullable', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:200'],
            'notify' => ['boolean'],
        ]);

        if (! $aramex->isConfigured()) {
            return back()->with('error', __('admin.shipping.aramex_not_configured'));
        }

        try {
            $shipment = $aramex->createShipment($order, (float) $data['weight_kg'], (int) ($data['pieces'] ?? 1), $data['note'] ?? null);
        } catch (\Throwable $e) {
            Log::warning('Aramex: could not create shipment', ['order' => $order->number, 'error' => $e->getMessage()]);

            return back()->with('error', __('admin.shipping.aramex_failed', ['reason' => $e->getMessage()]));
        }

        // Book it as a fulfilment, which is what tells the customer it has shipped.
        $fulfillments->fulfill(
            order: $order,
            quantities: null,               // everything outstanding
            carrier: 'aramex',
            tracking: $shipment['waybill'],
            notify: $request->boolean('notify', true),
            admin: $request->user('admin'),
        );

        $order->fulfillments()->latest('id')->first()?->forceFill(['label_url' => $shipment['label_url']])->save();

        return back()->with('success', __('admin.shipping.aramex_created', ['waybill' => $shipment['waybill']]));
    }

    private function ups(Request $request, Order $order, FulfillmentService $fulfillments): RedirectResponse
    {
        $data = $request->validate([
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:70'],
            'service' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Services\Shipping\UpsCarrier::SERVICES))],
            'note' => ['nullable', 'string', 'max:35'],
            'notify' => ['boolean'],
        ]);
        $ups = app(\App\Services\Shipping\UpsCarrier::class);
        if (! $ups->isConfigured()) {
            return back()->with('error', __('admin.shipping.ups_not_configured'));
        }

        try {
            $shipment = $ups->createShipment($order, (float) $data['weight_kg'], $data['service'], $data['note'] ?? null);
        } catch (\Throwable $e) {
            Log::warning('UPS: could not create shipment', ['order' => $order->number, 'error' => $e->getMessage()]);

            return back()->with('error', __('admin.shipping.ups_failed', ['reason' => $e->getMessage()]));
        }

        $fulfillments->fulfill(order: $order, quantities: null, carrier: 'ups', tracking: $shipment['waybill'], notify: $request->boolean('notify', true), admin: $request->user('admin'));
        $order->fulfillments()->latest('id')->first()?->forceFill(['label_url' => $shipment['label_path'] ? 'local:'.$shipment['label_path'] : null])->save();

        return back()->with('success', __('admin.shipping.ups_created', ['waybill' => $shipment['waybill']]));
    }

    /** Ask Aramex for the label again — links expire, the waybill does not. UPS labels are kept here. */
    public function label(Fulfillment $fulfillment, AramexCarrier $aramex): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        if (str_starts_with((string) $fulfillment->label_url, 'local:')) {
            $path = substr($fulfillment->label_url, 6);
            abort_unless(str_starts_with($path, 'labels/') && \Illuminate\Support\Facades\Storage::disk('local')->exists($path), 404);

            return \Illuminate\Support\Facades\Storage::disk('local')->response($path, basename($path), ['Content-Type' => 'image/gif', 'Cache-Control' => 'private, no-store']);
        }

        if (blank($fulfillment->tracking_number)) {
            return back()->with('error', __('admin.shipping.no_waybill'));
        }

        try {
            $url = $aramex->labelFor($fulfillment->tracking_number);
        } catch (\Throwable $e) {
            return back()->with('error', __('admin.shipping.aramex_failed', ['reason' => $e->getMessage()]));
        }

        if (blank($url)) {
            return back()->with('error', __('admin.shipping.no_label'));
        }

        $fulfillment->forceFill(['label_url' => $url])->save();

        return redirect()->away($url);
    }
}
