{{-- Brand directory (the design's screen): every active brand (Products → Brands) with its logo,
     city and line; the letters filter the cards in the page (js/pages.js). --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.brand_directory.brand_directory'))
@section('body_class', 'page-brands')

@section('content')
@php
    $grads = ['linear-gradient(135deg,#FBE5DD,#F6E3EC)', 'linear-gradient(135deg,#E3ECF8,#EEF3FA)', 'linear-gradient(135deg,#E6F1EC,#EEF3FA)', 'linear-gradient(135deg,#F3E8F0,#EEE6F6)', 'linear-gradient(135deg,#F4EADF,#FBEDE7)'];
    $letter = fn ($b) => mb_strtoupper(mb_substr(\Illuminate\Support\Str::ascii((string) $b->name), 0, 1));
    $letters = $brands->map($letter)->unique()->sort()->values();
    $pill = fn (bool $on) => 'border:1px solid '.($on ? '#222634' : '#E1E8F2').';background:'.($on ? '#222634' : '#FFFFFF').';color:'.($on ? '#FFFFFF' : '#222634');
@endphp
<main class="brand-directory-section" data-screen-label="Brand Directory" data-letters>
  <div class="brand-directory__div-2"><a class="brand-directory__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.brand_directory.home') }}</a><span>/</span><span class="brand-directory__span-4">{{ __('aurelle.brand_directory.brands') }}</span></div>
  <div class="brand-directory__div-5">
    <div class="brand-directory__div-6" data-glow="1"></div>
    <div class="brand-directory__div-7">
      <div class="brand-directory__div-8"><span class="brand-directory__span-9"></span>{{ __('aurelle.brand_directory.brand_directory') }}</div>
      <h1 class="brand-directory__h-10">{{ __('aurelle.brand_directory.the_houses') }} <em class="brand-directory__em-11">{{ __('aurelle.brand_directory.we_carry') }}</em></h1>
      <p class="brand-directory__p-12">{{ __('aurelle.brand_directory.independent_labels_and_cult') }}</p>
    </div>
  </div>
  <div class="brand-directory__div-13">
    <button class="brand-directory__button-14" type="button" data-letter="all" aria-pressed="true" style="{{ $pill(true) }}">{{ __('aurelle.home_best_sellers.all') }}</button>
    @foreach ($letters as $l)<button class="brand-directory__button-14" type="button" data-letter="{{ $l }}" aria-pressed="false" style="{{ $pill(false) }}">{{ $l }}</button>@endforeach
  </div>
  <div class="brand-directory__div-15">
    @foreach ($brands as $k => $b)
      <a class="brand-directory__button-16" data-btn data-letter-of="{{ $letter($b) }}" href="{{ store_route('brands.show', ['slug' => $b->slug]) }}">
        <span class="brand-directory__span-17" style="background:{{ $grads[$k % 5] }}"><span class="brand-directory__span-18" @if ($b->logoUrl()) style="background-image:url({{ $b->logoUrl() }})" @endif role="img" aria-label="{{ $b->name }}"></span>@if ($b->origin)<span class="brand-directory__span-19"><svg class="brand-directory__svg-20" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>{{ $b->origin }}</span>@endif</span>
        <span class="brand-directory__span-21"><span class="brand-directory__span-22">{{ $b->name }}</span><span class="brand-directory__span-23">{{ \Illuminate\Support\Str::limit(\App\Support\RichText::text((string) $b->description), 90) }}</span><span class="brand-directory__span-24"><span class="brand-directory__span-25">{{ trans_choice('aurelle.home_categories.products', (int) $b->product_count, ['count' => number_format((int) $b->product_count)]) }}</span><span class="brand-directory__span-26">{{ __('aurelle.brand_directory.shop') }}<svg class="brand-directory__svg-27" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></span></span>
      </a>
    @endforeach
  </div>
</main>
@endsection
