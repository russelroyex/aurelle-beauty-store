{{-- "Page not found" for shoppers (errors/layout picks it): the design's 404 screen with the two
     floating pictures (Online Store → Theme content → "Not found picture"), the way home and the
     search. --}}
@extends('storefront.layouts.app')

@section('body_class', 'page-404')
@section('title', __('aurelle.404.this_page_has_wandered'))
@section('noindex', true)

@section('content')
@php $pic = \App\Support\Themes\AurelleOptions::picture('not_found_image_id', 'medium'); @endphp
<main class="404-section" data-screen-label="404">
  <div class="404__div-2">
    <div class="404__div-3" data-float="1"><div class="404__div-4" @if ($pic) style="background-image:{{ $pic }}" @endif></div></div>
    <div class="404__div-5" data-float="1"><div class="404__div-6" @if ($pic) style="background-image:{{ $pic }}" @endif></div></div>
    <div class="404__div-7">
      <div class="404__div-8" data-pan="1" aria-hidden="true">404</div>
      <h1 class="404__h-9">{{ __('aurelle.404.this_page_has_wandered') }}</h1>
      <p class="404__p-10">{{ __('aurelle.404.the_link_may_be') }}</p>
      <div class="404__div-11">
        <a class="404__button-12" data-btn href="{{ store_route('home') }}">{{ __('aurelle.404.back_to_home') }}<span class="404__span-13"><svg class="404__svg-14" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a>
        <a class="404__button-15" data-btn href="{{ store_route('search') }}" data-open-search><svg class="404__svg-16" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.8-3.8"></path></svg>{{ __('aurelle.404.search_products') }}</a>
      </div>
    </div>
  </div>
</main>
@endsection
