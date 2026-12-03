{{-- One product in the Shop's list view (the design's list layout), from AurelleCards::card(). --}}
<div class="sidebar__div-36">
  <a class="sidebar__div-37" href="{{ $p['url'] }}" style="background-image:{{ $p['bg'] }}" aria-label="{{ $p['name'] }}"></a>
  <div class="sidebar__div-38">
    <div class="sidebar__div-39">{{ $p['type'] ? __('aurelle.sidebar.brand_type', ['brand' => $p['brand'], 'type' => $p['type']]) : $p['brand'] }}</div>
    <a class="sidebar__div-40" href="{{ $p['url'] }}">{{ $p['name'] }}</a>
    @if ($p['rating'] !== '')<div class="sidebar__div-41"><span class="sidebar__span-42">{{ $p['stars'] }}</span> {{ __('aurelle.sidebar.rating_reviewsstr', ['rating' => $p['rating'], 'reviewsStr' => $p['reviewsStr']]) }}</div>@endif
    @if ($p['desc'])<p class="sidebar__p-43">{{ \Illuminate\Support\Str::limit($p['desc'], 180) }}</p>@endif
    <div class="sidebar__div-44">
      <span class="sidebar__span-45">{{ $p['priceStr'] }}</span>
      @if ($p['hasOrig'])<span class="sidebar__span-46">{{ $p['origStr'] }}</span>@endif
      @if ($p['canBuy'] && ! $p['hasOptions'])
        <button class="sidebar__button-47" type="button" data-add="{{ $p['variantId'] }}">{{ __('aurelle.sidebar.add_to_bag') }}</button>
      @else
        <a class="sidebar__button-47" data-btn href="{{ $p['url'] }}">{{ $p['canBuy'] ? __('aurelle.card.choose') : __('aurelle.card.sold_out') }}</a>
      @endif
      <button class="sidebar__button-48" type="button" data-wish="{{ store_route('wishlist.toggle', ['product' => $p['id']]) }}" aria-pressed="{{ $p['wished'] ? 'true' : 'false' }}" aria-label="{{ __('aurelle.card.wishlist') }}" data-wish-label-on="♥" data-wish-label-off="♡">{{ $p['wished'] ? '♥' : '♡' }}</button>
    </div>
  </div>
</div>
