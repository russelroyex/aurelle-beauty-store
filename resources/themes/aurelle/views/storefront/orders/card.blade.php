{{-- The design's Order Tracking card for one order: steps, parcels, totals, items, address.
     $private: on the order's own page (its private link) — adds the invoice and returns. --}}
@php
    $tz = config('store.display_timezone');
    $stage = $order->stage();
    $when = fn ($d) => $d ? $d->timezone($tz)->translatedFormat('M j, H:i') : '';
    $paidOrCod = $order->payment_method === 'cod' || $order->paid_at;
    $steps = [
        ['l' => __('aurelle.order_tracking.placed'), 'd' => $when($order->placed_at), 'done' => true, 'icon' => '✓'],
        ['l' => __('aurelle.order_tracking.confirmed'), 'd' => $when($order->paid_at ?? ($order->payment_method === 'cod' ? $order->placed_at : null)), 'done' => (bool) $paidOrCod, 'icon' => '✓'],
        ['l' => __('aurelle.order_tracking.shipped'), 'd' => $when($order->shipped_at), 'done' => in_array($stage, ['shipped', 'delivered'], true), 'icon' => '✈'],
        ['l' => __('aurelle.order_tracking.delivered'), 'd' => $when($order->delivered_at), 'done' => $stage === 'delivered', 'icon' => '⌂'],
    ];
    $reached = collect($steps)->filter(fn ($s) => $s['done'])->keys()->last();
    $private ??= false;
    $label = ['awaiting_payment' => __('store.order.awaiting_payment'), 'confirmed' => __('aurelle.order_tracking.processing'), 'shipped' => __('aurelle.order_tracking.in_transit'), 'delivered' => __('aurelle.order_tracking.delivered'), 'cancelled' => __('store.order.cancelled')][$stage] ?? '';
    $parcels = $order->fulfillments()->orderBy('sequence')->get();
    $returnService = app(\App\Services\Returns\ReturnService::class);
    $orderReturns = $order->returns()->withSum('items as units', 'quantity')->get();
@endphp
    <div class="order-tracking__div-17">
      <div class="order-tracking__div-18">
        <div class="order-tracking__div-19">
          <div class="order-tracking__div-20"><span class="order-tracking__span-21">{{ __('aurelle.order_tracking.order_trackno', ['trackNo' => $order->number]) }}</span><span class="order-tracking__span-22">{{ __('aurelle.order_tracking.placed_on', ['date' => $order->placed_at->timezone($tz)->translatedFormat('l, M j')]) }}</span></div>
          <span class="order-tracking__span-23" @if ($stage === 'cancelled') style="background:#FBF1F2;color:#B5606F" @endif>@if (in_array($stage, ['confirmed', 'shipped'], true))<span class="order-tracking__span-24" data-pulse="1"></span>@endif{{ $label }}</span>
        </div>
        @if ($stage !== 'cancelled')
          <div class="order-tracking__div-25">
            <span class="order-tracking__span-26"></span>
            <span class="order-tracking__span-27" style="width:{{ $reached === null ? 0 : round($reached / 3 * 100) }}%"></span>
            @foreach ($steps as $i => $t)
              @php $on = $t['done']; $now = $i === $reached; @endphp
              <div class="order-tracking__div-28" @if ($now) aria-current="step" @endif>
                <span class="order-tracking__span-29" style="background:{{ $on ? ($now ? '#B5606F' : '#222634') : '#FFFFFF' }};color:{{ $on ? '#FFFFFF' : '#A0A6B5' }};box-shadow:0 0 0 1px {{ $on ? 'transparent' : '#CDD7E6' }}">{{ $t['icon'] }}</span>
                <span class="order-tracking__span-30" style="color:{{ $on ? '#222634' : '#A0A6B5' }}">{{ $t['l'] }}</span>
                <span class="order-tracking__span-31">{{ $t['d'] }}</span>
              </div>
            @endforeach
          </div>
        @endif
        <div class="order-tracking__div-32">
          @foreach ($parcels as $f)
            <div class="order-tracking__div-33"><span class="order-tracking__span-34">{{ $when($f->created_at) }}</span><span><strong class="order-tracking__strong-35">{{ $f->delivered_at ? __('aurelle.order_tracking.parcel_delivered', ['n' => $f->sequence]) : __('aurelle.order_tracking.parcel_shipped', ['n' => $f->sequence]) }}</strong>@if ($f->carrier || $f->tracking_number) · <span class="order-tracking__span-36">{{ trim($f->carrier.' '.$f->tracking_number) }}</span>@endif</span></div>
          @endforeach
          @if ($parcels->isEmpty() && $order->tracking_number)
            <div class="order-tracking__div-33"><span class="order-tracking__span-34">{{ $when($order->shipped_at) }}</span><span><strong class="order-tracking__strong-35">{{ __('store.order.tracking', ['carrier' => $order->carrier, 'number' => $order->tracking_number]) }}</strong></span></div>
          @endif
          <div class="order-tracking__div-33"><span class="order-tracking__span-34">{{ $when($order->placed_at) }}</span><span><strong class="order-tracking__strong-35">{{ __('aurelle.order_tracking.order_placed') }}</strong> · <span class="order-tracking__span-36">{{ $order->payment_method === 'cod' ? __('aurelle.order_tracking.pay_on_delivery') : ($order->paid_at ? __('aurelle.order_tracking.paid') : __('store.order.awaiting_payment')) }}</span></span></div>
        </div>
        <div style="margin-top:22px">@include('storefront.orders.totals')</div>
      </div>
      <div class="order-tracking__div-37">
        <span class="order-tracking__span-38">{{ __('aurelle.order_tracking.in_this_parcel') }}</span>
        @foreach ($order->items as $item)
          <div class="order-tracking__div-39">
            <span class="order-tracking__span-40" @if ($item->image) style="background-image:url({{ $item->image }})" @endif></span>
            <span class="order-tracking__span-41"><span class="order-tracking__span-42">{{ $item->variant_title ?: __('store.order.qty', ['count' => $item->quantity]) }}</span><span class="order-tracking__span-43">{{ $item->name }}@if ($item->quantity > 1) × {{ $item->quantity }}@endif</span></span>
            <span class="order-tracking__span-44">{{ price_order($item->line_total, $order) }}</span>
          </div>
        @endforeach
        <div class="order-tracking__div-45">{{ __('aurelle.order_tracking.shipping_to') }} <strong>{{ $order->ship_name }}</strong> · {{ $order->ship_address_line }}@if ($order->ship_building), {{ $order->ship_building }}@endif, {{ $order->ship_city }}, {{ $order->shipRegionName() }}@if ($order->ship_postcode) {{ $order->ship_postcode }}@endif</div>
        @if ($private)
        <a class="order-tracking__button-46" data-btn href="{{ \App\Support\OrderAccess::url($order, 'orders.invoice') }}" target="_blank" rel="noopener">{{ __('store.order.invoice') }}</a>
        @endif
        @if ($private && $returnService->canRequest($order))
          <a class="order-tracking__button-46" data-btn href="{{ \App\Support\OrderAccess::url($order, 'returns.create') }}" style="margin-top:10px">{{ __('store.returns.start') }}</a>
        @endif
        @foreach ($orderReturns as $r)
          <div class="order-tracking__div-45">{{ $r->number }} · {{ __("store.returns.resolutions.{$r->resolution}") }} · <span class="au-badge">{{ __("store.returns.status.{$r->status}") }}</span></div>
        @endforeach
        <a class="order-tracking__button-46" data-btn href="{{ Route::has('pages.show') ? store_route('pages.show', ['slug' => 'contact']) : store_route('home') }}" style="margin-top:10px">{{ __('aurelle.order_tracking.need_help_with_this') }}</a>
      </div>
    </div>
