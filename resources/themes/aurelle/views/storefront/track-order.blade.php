{{-- Track order: the design's Order Tracking screen. Order number + email find the order
     (TrackOrderController, rate limited); the card shows its progress without the private
     links (invoice, returns), which stay on the order's own page. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.order_tracking.track_order'))
@section('body_class', 'page-track')
@section('noindex', true)

@section('content')
@php $pic = \App\Support\Themes\AurelleOptions::picture('track_image_id'); @endphp
<main class="order-tracking-section" data-screen-label="Order Tracking">
  <div class="order-tracking__div-2"><a class="order-tracking__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.order_tracking.home') }}</a><span>/</span><span class="order-tracking__span-4">{{ __('aurelle.order_tracking.track_order') }}</span></div>
  <div class="order-tracking__div-5" @if ($pic) style="background-image:linear-gradient(120deg,rgba(251,229,221,.92),rgba(238,243,250,.88)),{{ $pic }};background-size:cover;background-position:center" @endif>
    <div class="order-tracking__div-6" data-glow="1"></div>
    <div class="order-tracking__div-7">
      <div class="order-tracking__div-8"><span class="order-tracking__span-9"></span>{{ __('aurelle.order_tracking.order_tracking') }}</div>
      <h1 class="order-tracking__h-10">{{ __('aurelle.order_tracking.where_s_my') }} <em class="order-tracking__em-11">{{ __('aurelle.order_tracking.order') }}</em></h1>
      <p class="order-tracking__p-12">{{ __('aurelle.order_tracking.enter_your_order_number') }}</p>
      <form class="order-tracking__form-13" method="POST" action="{{ store_route('track-order.lookup') }}">
        @csrf
        <input class="order-tracking__input-14" name="number" required maxlength="30" value="{{ old('number', request('number')) }}" placeholder="{{ __('aurelle.order_tracking.order_number_e_g') }}" aria-label="{{ __('aurelle.order_tracking.order_number') }}" dir="ltr">
        <input class="order-tracking__input-14" name="email" type="email" required maxlength="255" value="{{ old('email', request('email', auth('web')->user()?->email)) }}" placeholder="{{ __('aurelle.checkout.email_address') }}" aria-label="{{ __('aurelle.checkout.email_address') }}" dir="ltr">
        <button class="order-tracking__button-15" type="submit"><svg class="order-tracking__svg-16" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.8-3.8"></path></svg>{{ __('aurelle.order_tracking.track') }}</button>
      </form>
      @if ($errors->any())<p class="au-error" role="alert">{{ $errors->first() }}</p>@endif
      @if (! empty($notFound))<p class="au-alert" role="alert" style="margin-top:14px">{{ __('aurelle.order_tracking.not_found') }}</p>@endif
    </div>
  </div>
  @if ($order)
    @include('storefront.orders.card', ['order' => $order, 'private' => false])
  @endif
</main>
@endsection
