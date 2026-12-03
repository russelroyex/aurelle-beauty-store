{{-- Order history (the design's "Order history" panel), ten to a page. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.sidebar.order_history'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
<x-store.account active="orders" :title="__('aurelle.sidebar.order_history')">
  <div class="sidebar__div-101" data-pop="1">
    <h1 class="sidebar__h-102">{{ __('aurelle.sidebar.order_history') }}</h1>
    @forelse ($orders as $o)
      @include('storefront.account.order-row', ['o' => $o, 'n' => [103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113]])
    @empty
      <div class="au-empty"><div class="au-empty-ico" aria-hidden="true"><x-store.icon name="box" :size="30" :stroke="1.5" /></div><h2 class="au-h3">{{ __('aurelle.account.no_orders') }}</h2><p class="au-p">{{ __('aurelle.account.no_orders_text') }}</p><a class="au-btn" href="{{ store_route('shop') }}">{{ __('aurelle.bag.start_shopping') }} →</a></div>
    @endforelse
    @include('storefront.account.pager', ['page' => $orders])
  </div>
</x-store.account>
@endsection
