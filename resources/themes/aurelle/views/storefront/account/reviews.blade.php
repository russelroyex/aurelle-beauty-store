{{-- The customer's own reviews (the design's "My reviews" panel), with their moderation state. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.sidebar.my_reviews'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
<x-store.account active="reviews" :title="__('aurelle.sidebar.my_reviews')">
  <div class="sidebar__div-144" data-pop="1">
    <h1 class="sidebar__h-145">{{ __('aurelle.sidebar.my_reviews') }}</h1>
    @forelse ($reviews as $r)
      <div class="sidebar__div-146">
        <span class="sidebar__span-147" style="background-image:{{ \App\Support\Themes\AurelleCards::bg($r->product?->media->first(), 'thumb') }}"></span>
        <div class="sidebar__div-148">
          @if ($r->product)<a class="sidebar__span-149" href="{{ store_route('products.show', ['slug' => $r->product->slug]) }}">{{ $r->product->name }}</a>@endif
          <span class="sidebar__span-150" aria-label="{{ trans_choice('store.reviews.star_choice', $r->rating, ['count' => $r->rating]) }}">{{ \App\Support\Themes\AurelleCards::stars((float) $r->rating) }}</span>
          <span class="sidebar__span-151">{{ $r->body }}</span>
          <span class="sidebar__span-152">{{ $r->created_at->translatedFormat('M j, Y') }} · <span class="au-badge {{ $r->status === 'approved' ? 'ok' : ($r->status === 'pending' ? 'wait' : 'off') }}">{{ __('aurelle.account.review_'.$r->status) }}</span></span>
        </div>
      </div>
    @empty
      <div class="au-empty"><div class="au-empty-ico" aria-hidden="true"><x-store.icon name="star" :size="30" :stroke="1.5" /></div><h2 class="au-h3">{{ __('aurelle.account.no_reviews') }}</h2><p class="au-p">{{ __('aurelle.account.no_reviews_text') }}</p></div>
    @endforelse
    @include('storefront.account.pager', ['page' => $reviews])
  </div>
</x-store.account>
@endsection
