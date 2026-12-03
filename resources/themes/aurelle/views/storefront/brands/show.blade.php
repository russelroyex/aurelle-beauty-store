{{-- A brand: the Shop screen's head with the brand's picture, city and story, then its products
     (8 to a page, "Load more" adds the next page). --}}
@extends('storefront.layouts.app')

@section('title', $brand->name)
@section('meta_description', \Illuminate\Support\Str::limit(\App\Support\RichText::text((string) $brand->description), 160))
@section('body_class', 'page-shop page-brand')

@section('content')
@php
    $brand->loadMissing('image');
    $items = $products->getCollection()->map(fn ($p) => \App\Support\Themes\AurelleCards::card($p))->all();
    $total = $products->total();
    $shown = min($total, $products->currentPage() * $products->perPage());
@endphp
<main class="shop-section" data-screen-label="Brand">
  <div class="shop__div-2"><a class="shop__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.shop.home') }}</a><span>/</span><a href="{{ store_route('brands') }}">{{ __('aurelle.brand_directory.brands') }}</a><span>/</span><span class="shop__span-4">{{ $brand->name }}</span></div>
  <div class="home-brands__div-10 au-brand-hero">
    <div class="home-brands__div-11" style="opacity:1"><div class="home-brands__div-12" data-kenburns="1" style="background-image:{{ \App\Support\Themes\Aurelle::bg($brand->image) }}"></div></div>
    <div class="home-brands__div-13"></div>
    <div class="home-brands__div-14">
      @if ($brand->origin)<div class="home-brands__div-15"><span class="home-brands__span-17"></span>{{ $brand->origin }}</div>@endif
      <h1 class="home-brands__div-18">{{ $brand->name }}</h1>
      @if ($brand->description)<div class="home-brands__div-19">{{ \App\Support\RichText::text((string) $brand->description) }}</div>@endif
    </div>
  </div>
  <div class="shop__div-5"><div></div><div class="shop__div-8">{{ trans_choice('aurelle.shop.resultcount_products', $total, ['resultCount' => number_format($total)]) }}</div></div>
  @if ($items !== [])
    <div class="sidebar__div-34 au-wish-grid" data-grid>@foreach ($items as $item)<x-store.product-card :p="$item" />@endforeach</div>
    <div data-list hidden></div>
    <div class="sidebar__div-53">
      <div class="sidebar__div-54" data-shown-text="{{ __('aurelle.sidebar.showing_showncount_of_resultcount', ['shownCount' => '#', 'resultCount' => number_format($total)]) }}">{{ __('aurelle.sidebar.showing_showncount_of_resultcount', ['shownCount' => number_format($shown), 'resultCount' => number_format($total)]) }}</div>
      <div class="sidebar__div-55"><div class="sidebar__div-56" data-shown-bar style="width:{{ round($shown / max(1, $total) * 100) }}%"></div></div>
      @if ($products->hasMorePages())<a class="sidebar__button-57" data-btn data-more="{{ $products->nextPageUrl() }}" data-total="{{ $total }}" href="{{ $products->nextPageUrl() }}">{{ __('aurelle.sidebar.load_more') }}</a>@endif
    </div>
  @else
    <div class="sidebar__div-49"><div class="au-empty-ico"><x-store.icon name="grid" :size="30" :stroke="1.5" /></div><div class="sidebar__div-50">{{ __('aurelle.shop.empty_brand') }}</div><a class="sidebar__button-52" data-btn href="{{ store_route('shop') }}">{{ __('aurelle.shop.title_all') }}</a></div>
  @endif
</main>
@endsection
