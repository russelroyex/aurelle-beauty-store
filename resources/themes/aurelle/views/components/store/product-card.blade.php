@props(['p'])
{{-- The design's product card (ProductCard v3), from App\Support\Themes\AurelleCards::card(). --}}
<div class="sc-host"><div class="product-card__div-1">
  <div class="product-card__div-2">
    <a class="product-card__div-3" href="{{ $p['url'] }}" style="background-image:{{ $p['bg'] }}" aria-label="{{ $p['name'] }}"></a>
    <a class="product-card__div-4" href="{{ $p['url'] }}" style="background-image:{{ $p['bg2'] }}" tabindex="-1" aria-hidden="true"></a>
    @if ($p['hasBadge'])
      <span class="product-card__span-5" style="background:{{ $p['badgeBg'] }};color:{{ $p['badgeFg'] }}">{{ $p['badge'] }}</span>
    @endif
    @if ($p['hasOrig'])
      <span class="product-card__span-6">{{ $p['off'] }}</span>
    @endif
    <div class="product-card__div-7">
      <button class="product-card__button-8" type="button" data-wish="{{ store_route('wishlist.toggle', ['product' => $p['id']]) }}" aria-pressed="{{ $p['wished'] ? 'true' : 'false' }}" aria-label="{{ __('aurelle.card.wishlist') }}" title="{{ __('aurelle.card.wishlist_title') }}">
        <svg class="product-card__svg-9" viewBox="0 0 24 24" style="fill:{{ $p['heartFill'] }};stroke:{{ $p['heartStroke'] }}"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>
      </button>
      @if ($p['quick'])
        <button class="product-card__button-10" type="button" data-quick="{{ $p['quick'] }}" aria-label="{{ __('aurelle.card.quick_view') }}" title="{{ __('aurelle.card.quick_view') }}">
          <svg class="product-card__svg-11" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
        </button>
      @endif
    </div>
  </div>
  <div class="product-card__div-12">
    <div class="product-card__div-13">
      <span class="product-card__span-14">{{ $p['brand'] }}</span>
      @if ($p['rating'] !== '')<span class="product-card__span-15"><span class="product-card__span-16">★</span>{{ $p['rating'] }}<span class="product-card__span-17">({{ $p['reviewsStr'] }})</span></span>@endif
    </div>
    <a class="product-card__div-18" href="{{ $p['url'] }}">{{ $p['name'] }}</a>
    <div class="product-card__div-19">
      <div class="product-card__div-20">
        <span class="product-card__span-21">{{ $p['priceStr'] }}</span>
        @if ($p['hasOrig'])<span class="product-card__span-22">{{ $p['origStr'] }}</span>@endif
      </div>
      @if ($p['canBuy'] && ! $p['hasOptions'])
        <button class="product-card__button-23" type="button" data-add="{{ $p['variantId'] }}" aria-label="{{ __('aurelle.card.add_to_bag') }}">
          <svg class="product-card__svg-24" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>{{ __('aurelle.card.add') }}
        </button>
      @else
        <a class="product-card__button-23" data-btn href="{{ $p['url'] }}" aria-label="{{ $p['canBuy'] ? __('aurelle.card.choose') : __('aurelle.card.sold_out') }}">
          <svg class="product-card__svg-24" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>{{ $p['canBuy'] ? __('aurelle.card.choose') : __('aurelle.card.sold_out') }}
        </a>
      @endif
    </div>
  </div>
</div></div>
