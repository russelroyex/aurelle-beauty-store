{{--
    Order page (its private link): the design's "Order confirmed" message right after placing
    it, then the design's Order Tracking card — the four steps with their dates, the parcels
    (carrier and tracking number), what is in the order, the totals, the address, paying again
    when an online payment was not finished, the invoice and returns.
    Reached only through OrderAccess (the private token).
--}}
@extends('storefront.layouts.app')

@section('title', __('store.order.title', ['number' => $order->number]))
@section('body_class', 'page-order')
@section('noindex', true)

@if (session('placed') && settings()->get('tracking.ga_measurement_id') && ! $order->awaitsOnlinePayment())
    @push('meta')@include('storefront.orders.purchase-event', ['order' => $order])@endpush
@endif

@section('content')
@php $stage = $order->stage(); @endphp
<main data-screen-label="Order">
  @if (session('placed') && $stage !== 'awaiting_payment')
    <section class="order-confirmed-section" data-screen-label="Order Confirmed">
      <div class="order-confirmed__div-2" data-pop="1"><svg class="order-confirmed__svg-3" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg></div>
      <div class="order-confirmed__div-4">{{ __('aurelle.order_confirmed.order_orderno', ['orderNo' => $order->number]) }}</div>
      <h1 class="order-confirmed__h-5">{{ __('aurelle.order_confirmed.thank_you_your_ritual') }}</h1>
      <p class="order-confirmed__p-6">{{ __('aurelle.order_confirmed.we_ve_emailed_your', ['email' => $order->email]) }}</p>
      <a class="order-confirmed__button-7" data-btn href="{{ store_route('home') }}">{{ __('aurelle.order_confirmed.back_to_aurelle', ['name' => settings()->trans('general.store_name')]) }}</a>
    </section>
  @else
    <h1 class="au-sr">{{ __('store.order.title', ['number' => $order->number]) }}</h1>
  @endif

  <section class="order-tracking-section">
    <div class="order-tracking__div-2"><a class="order-tracking__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.order_tracking.home') }}</a><span>/</span>@auth('web')<a href="{{ store_route('account.orders') }}">{{ __('aurelle.order_tracking.my_orders') }}</a><span>/</span>@endauth<span class="order-tracking__span-4">{{ $order->number }}</span></div>

    @if ($stage === 'awaiting_payment')
      <div class="au-alert" style="margin-top:20px" role="status">
        <b>{{ request('payment') === 'cancelled' ? __('store.order.payment_cancelled') : __('store.order.awaiting_payment') }}</b>
        <div style="margin-top:4px">{{ __('store.order.awaiting_payment_text', ['minutes' => config('store.unpaid_order_minutes')]) }}</div>
        @if (session('payment_error'))<div class="au-error">{{ session('payment_error') }}</div>@endif
        <form method="POST" action="{{ \App\Support\OrderAccess::url($order, 'orders.pay') }}" style="margin-top:12px">@csrf<button class="au-btn" type="submit">{{ __('store.order.pay_now', ['total' => price_order($order->grand_total, $order)]) }}</button></form>
      </div>
    @endif

    @include('storefront.orders.card', ['order' => $order, 'private' => true])
  </section>
</main>
@endsection
