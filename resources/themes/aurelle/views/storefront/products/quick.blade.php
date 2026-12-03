{{-- Quick view (from a product card's eye button): fetched into the overlay box
     (partials/overlays, data-quick-box). Products with choices send the shopper to the page. --}}
@php $product->loadMissing('brandRecord'); $qp = \App\Support\Themes\AurelleCards::card($product); @endphp
<div class="footer__div-118">
  <button class="footer__button-119" type="button" data-close-quick aria-label="{{ __('aurelle.footer.close') }}">×</button>
  <div class="footer__div-120" style="background-image:{{ \App\Support\Themes\AurelleCards::bg($product->media->first(), 'large') }}" role="img" aria-label="{{ $product->name }}"></div>
  <div class="footer__div-121">
    <div class="footer__div-122">{{ $qp['brand'] }}</div>
    <h2 class="footer__div-123">{{ $qp['name'] }}</h2>
    @if ($qp['rating'] !== '')<div class="footer__div-124"><span class="footer__span-125">{{ $qp['stars'] }}</span> {{ __('aurelle.footer.rating_reviewsstr_reviews', ['rating' => $qp['rating'], 'reviewsStr' => $qp['reviewsStr']]) }}</div>@endif
    <div class="footer__div-126"><span class="footer__span-127">{{ $qp['priceStr'] }}</span>@if ($qp['hasOrig'])<span class="footer__span-128">{{ $qp['origStr'] }}</span>@endif</div>
    @if ($qp['desc'])<p class="footer__p-129">{{ \Illuminate\Support\Str::limit($qp['desc'], 220) }}</p>@endif
    <div class="footer__div-130">
      @if ($qp['canBuy'] && ! $qp['hasOptions'])
        <button class="footer__button-131" type="button" data-add="{{ $qp['variantId'] }}" data-then-close>{{ __('aurelle.footer.add_to_bag') }}</button>
      @else
        <a class="footer__button-131" data-btn href="{{ $qp['url'] }}">{{ $qp['canBuy'] ? __('aurelle.card.choose') : __('aurelle.card.sold_out') }}</a>
      @endif
      <button class="footer__button-132" type="button" data-wish="{{ store_route('wishlist.toggle', ['product' => $product->id]) }}" aria-pressed="{{ $qp['wished'] ? 'true' : 'false' }}" aria-label="{{ __('aurelle.card.wishlist') }}" data-wish-label-on="♥" data-wish-label-off="♡">{{ $qp['wished'] ? '♥' : '♡' }}</button>
    </div>
    <a class="footer__button-133" data-btn href="{{ $qp['url'] }}">{{ __('aurelle.footer.view_full_details') }}</a>
  </div>
</div>
