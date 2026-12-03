{{-- Wishlist: the saved products in the Shop screen's grid, with a link to share the list.
     A shared list (?items=…) is read-only. Empty: the approved "Empty states" mockup. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.wishlist.title'))
@section('body_class', 'page-shop page-wishlist')
@section('noindex', true)

@section('content')
@php $products->loadMissing("brandRecord"); $items = $products->map(fn ($p) => \App\Support\Themes\AurelleCards::card($p))->all(); @endphp
<main class="shop-section" data-screen-label="Wishlist">
  <div class="shop__div-2"><a class="shop__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.shop.home') }}</a><span>/</span><span class="shop__span-4">{{ __('aurelle.wishlist.title') }}</span></div>
  <div class="shop__div-5">
    <div>
      <h1 class="shop__h-6">{{ $shared ? __('aurelle.wishlist.shared_title') : __('aurelle.wishlist.title') }}</h1>
      <p class="shop__p-7">{{ $shared ? __('aurelle.wishlist.shared_sub') : __('aurelle.wishlist.sub') }}</p>
    </div>
    @if ($items !== [] && ! $shared)
      <button class="shop__button-15" type="button" data-copy="{{ $shareUrl }}" data-copied="{{ __('aurelle.home_offers.copied') }}" data-copied-toast="{{ __('aurelle.wishlist.link_copied') }}">{{ __('aurelle.wishlist.share') }}</button>
    @endif
  </div>
  @if ($items !== [])
    <div class="sidebar__div-34 au-wish-grid">
      @foreach ($items as $item)<x-store.product-card :p="$item" />@endforeach
    </div>
  @else
    <div class="sidebar__div-49">
      <div class="au-empty-ico"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg></div>
      <div class="sidebar__div-50">{{ __('aurelle.wishlist.empty_title') }}</div>
      <p class="sidebar__p-51">{{ __('aurelle.sidebar.nothing_saved_yet_tap') }}</p>
      <a class="sidebar__button-52" data-btn href="{{ store_route('shop') }}">{{ __('aurelle.wishlist.browse') }}</a>
    </div>
  @endif
</main>
@endsection
