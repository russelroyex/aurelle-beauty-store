{{-- Wishlist inside the account (the design's Wishlist panel). --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.sidebar.wishlist'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
<x-store.account active="wishlist" :title="__('aurelle.sidebar.wishlist')">
  <div class="sidebar__div-114" data-pop="1">
    <h1 class="sidebar__h-115">{{ __('aurelle.sidebar.wishlist') }}</h1>
    @if ($products->isNotEmpty())
      <div class="sidebar__div-116">@foreach ($products as $p)<x-store.product-card :p="\App\Support\Themes\AurelleCards::card($p)" />@endforeach</div>
    @else
      <div class="sidebar__div-117">{{ __('aurelle.sidebar.nothing_saved_yet_tap') }}</div>
    @endif
  </div>
</x-store.account>
@endsection
