{{--
    Product page — the design's Product Detail screen. Gallery with hover zoom, choices (shade,
    size…) when the product has them, quantity, add to bag / buy now, the reassurance row, the
    accordion, "Frequently bought together", reviews (with the form for signed-in customers) and
    related products. Behaviour: js/product.js. Data: App\Support\Themes\AurelleProduct.
--}}
@extends('storefront.layouts.app')

@section('title', $product->seo_title ?: $product->name)
@section('meta_description', \Illuminate\Support\Str::limit($product->seo_description ?: \App\Support\Themes\AurelleProduct::summary($product), 160))
@section('og_type', 'product')
@section('og_image', $product->media->first()?->absoluteUrl('large') ?? '')
@section('body_class', 'page-product')

@push('meta')
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! \App\Services\Seo\StructuredData::encode(app(\App\Services\Seo\StructuredData::class)->product($product)) !!}</script>
@endpush

@section('content')
@php
    use App\Support\Themes\AurelleProduct as AP;
    $product->loadMissing('brandRecord');
    $related->loadMissing('brandRecord');
    $pp = \App\Support\Themes\AurelleCards::card($product);
    $gallery = AP::gallery($product);
    $variant = $selected;
    $onSale = $variant->isOnSale();
    $hasSkin = ! empty($product->skin_types);
    $fbt = AP::together($product);
    $accordion = AP::accordion($product);
    $trust = AP::trust($product);
    $reviews = AP::reviews($product);
    $customer = auth('web')->user();
    $mine = $customer ? $product->reviews()->where('user_id', $customer->id)->first() : null;
    $left = $variant->track_inventory && ! $variant->allow_backorder ? $variant->stock_quantity : null;
    $stockText = ! $variant->isInStock() ? __('aurelle.product_detail.out_of_stock') : ($left !== null && $left <= 5 ? trans_choice('aurelle.product_detail.only_left', $left, ['count' => $left]) : __('aurelle.product_detail.in_stock'));
    $cat = $category;
@endphp
<main class="product-detail-section" data-screen-label="Product Detail" data-product='@json($config)' data-msg-out="{{ __('aurelle.product_detail.out_of_stock') }}" data-msg-in="{{ __('aurelle.product_detail.in_stock') }}" data-add-label="{{ __('aurelle.product_detail.add_to_bag_pdplinetotal', ['pdpLineTotal' => '%']) }}">
  <div class="product-detail__div-2"><a class="product-detail__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.product_detail.home') }}</a><span>/</span>@if ($cat)<a class="product-detail__button-4" data-btn href="{{ store_route('collections.show', ['slug' => $cat->slug]) }}">{{ $cat->name }}</a><span>/</span>@endif<span class="product-detail__span-5">{{ $product->name }}</span></div>
  <div class="product-detail__div-6">
    <div class="product-detail__div-7">
      <div class="product-detail__div-8">
        @foreach ($gallery as $i => $g)
          <button class="product-detail__button-9" type="button" data-thumb="{{ $g['big'] }}" aria-label="{{ __('aurelle.product_detail.view_image') }}" style="border:1.5px solid {{ $i === 0 ? '#222634' : 'transparent' }}"><span class="product-detail__span-10" style="background-image:{{ $g['bg'] }}"></span></button>
        @endforeach
      </div>
      <div class="product-detail__div-11" data-zoom role="img" aria-label="{{ $gallery[0]['alt'] }}" style="background-image:{{ $gallery[0]['big'] }}">
        @if ($pp['hasBadge'])<span class="product-detail__span-12" style="background:{{ $pp['badgeBg'] }};color:{{ $pp['badgeFg'] }}">{{ $pp['badge'] }}</span>@endif
        <span class="product-detail__span-13" data-v="d">{{ __('aurelle.product_detail.hover_to_zoom') }}</span>
      </div>
    </div>

    <div class="product-detail__div-14">
      <div>
        @if ($product->brandRecord)<a class="product-detail__button-15" data-btn href="{{ store_route('brands.show', ['slug' => $product->brandRecord->slug]) }}">{{ $product->brandRecord->name }}</a>@endif
        <h1 class="product-detail__h-16">{{ $product->name }}</h1>
        <div class="product-detail__div-17">
          @if ($pp['rating'] !== '')<a href="#reviews" class="au-link-plain"><span class="product-detail__span-18">{{ $pp['stars'] }}</span>{{ __('aurelle.product_detail.rating_reviewsstr_reviews', ['rating' => $pp['rating'], 'reviewsStr' => $pp['reviewsStr']]) }}</a>@else{{ __('aurelle.product_detail.no_reviews_yet') }}@endif
          @if ($pp['type'] || $pp['size'])<span class="product-detail__span-19">|</span>{{ trim($pp['type'].($pp['type'] && $pp['size'] ? ' · ' : '').$pp['size']) }}@endif
        </div>
      </div>
      <div class="product-detail__div-20">
        <span class="product-detail__span-21" data-price>{{ price($variant->price) }}</span>
        <span class="product-detail__span-22" data-compare @unless ($onSale) hidden @endunless>{{ $onSale ? price($variant->compare_at_price) : '' }}</span>
        <span class="product-detail__span-23" data-save @unless ($onSale) hidden @endunless data-save-label="{{ __('aurelle.product_detail.save_off', ['off' => '%']) }}">{{ $onSale ? __('aurelle.product_detail.save_off', ['off' => round(100 - $variant->price->minor / $variant->compare_at_price->minor * 100).'%']) : '' }}</span>
      </div>
      @if ($summary = AP::summary($product))<p class="product-detail__p-24">{{ \Illuminate\Support\Str::limit($summary, 320) }}</p>@endif
      <div class="product-detail__div-25" data-stock><span class="product-detail__span-26" @unless ($variant->isInStock()) style="background:#C0392B" @endunless></span><span data-stock-text>{{ $stockText }}</span></div>

      @foreach ($config['options'] as $option)
        <div data-option-group="{{ $option['id'] }}">
          <div class="product-detail__div-27">{{ $option['name'] }}</div>
          <div class="product-detail__div-28" role="radiogroup" aria-label="{{ $option['name'] }}">
            @foreach ($option['values'] as $value)
              @php $on = $variant->optionValues->contains('id', $value['id']); @endphp
              <button class="product-detail__span-29" type="button" role="radio" data-option="{{ $option['id'] }}" data-value="{{ $value['id'] }}" aria-checked="{{ $on ? 'true' : 'false' }}" style="border:1px solid {{ $on ? '#222634' : '#E1E8F2' }};background:{{ $on ? '#F5F8FC' : 'transparent' }};color:#222634;cursor:pointer">{{ $value['label'] }}</button>
            @endforeach
          </div>
        </div>
      @endforeach

      @if ($hasSkin)
        <div>
          <div class="product-detail__div-27">{{ __('aurelle.product_detail.suitable_for') }}</div>
          <div class="product-detail__div-28">
            @foreach (AP::skins($product) as $k)
              <span class="product-detail__span-29" style="border:1px solid {{ $k['ok'] ? '#222634' : '#E1E8F2' }};background:{{ $k['ok'] ? '#F5F8FC' : 'transparent' }};color:{{ $k['ok'] ? '#222634' : '#A0969A' }};text-decoration:{{ $k['ok'] ? 'none' : 'line-through' }}">@unless ($k['ok'])<span class="au-sr">{{ __('aurelle.product_detail.not_for') }} </span>@endunless{{ $k['label'] }}</span>
            @endforeach
          </div>
        </div>
      @endif

      <div class="product-detail__div-30" data-buy-box @unless ($variant->isPurchasable()) hidden @endunless>
        <div class="product-detail__div-31">
          <button class="product-detail__button-32" type="button" data-qty-step="-1" aria-label="{{ __('aurelle.product_detail.decrease') }}">−</button>
          <span class="product-detail__span-33" data-qty aria-live="polite">1</span>
          <button class="product-detail__button-34" type="button" data-qty-step="1" aria-label="{{ __('aurelle.product_detail.increase') }}">+</button>
        </div>
        <button class="product-detail__button-35" type="button" data-add="{{ $variant->id }}" data-qty-from="[data-qty-value]" data-add-main>{{ __('aurelle.product_detail.add_to_bag_pdplinetotal', ['pdpLineTotal' => price($variant->price)]) }}</button>
        <input type="hidden" data-qty-value value="1">
        <button class="product-detail__button-36" type="button" data-wish="{{ store_route('wishlist.toggle', ['product' => $product->id]) }}" aria-pressed="{{ $pp['wished'] ? 'true' : 'false' }}" aria-label="{{ __('aurelle.product_detail.wishlist') }}">
          <svg class="product-detail__svg-37" viewBox="0 0 24 24" style="fill:{{ $pp['heartFill'] }};stroke:{{ $pp['heartStroke'] }}"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>
        </button>
      </div>
      <button class="product-detail__button-38" type="button" data-buy-now="{{ store_route('checkout') }}" @unless ($variant->isPurchasable()) hidden @endunless>{{ __('aurelle.product_detail.buy_now') }}</button>

      {{-- Sold out: ask to be told when it is back (Products → stock alerts). --}}
      <form class="au-notify" method="POST" action="{{ store_route('stock-alerts.store') }}" data-notify @if ($variant->isPurchasable()) hidden @endif>
        @csrf
        <input type="hidden" name="variant_id" value="{{ $variant->id }}" data-notify-variant>
        <label class="product-detail__div-27" for="notify-email">{{ __('aurelle.product_detail.notify_title') }}</label>
        <div class="product-detail__div-30">
          <input id="notify-email" class="au-input" type="email" name="email" required maxlength="190" autocomplete="email" value="{{ $customer?->email }}" placeholder="{{ __('aurelle.product_detail.notify_placeholder') }}">
          <button class="product-detail__button-35" type="submit">{{ __('aurelle.product_detail.notify_button') }}</button>
        </div>
      </form>

      @if ($trust)
        <div class="product-detail__div-39">
          @foreach ($trust as $k => [$t, $d])
            <div class="product-detail__div-{{ 40 + $k * 2 }}"><div class="product-detail__div-{{ 41 + $k * 2 }}">{{ $t }}</div>{{ str_replace('{date}', now()->addWeekdays(4)->translatedFormat('D j M'), $d) }}</div>
          @endforeach
        </div>
      @endif
      <div class="product-detail__div-46">
        @foreach ($accordion as $i => [$key, $title, $html])
          <div class="product-detail__div-47">
            <button class="product-detail__button-48" type="button" data-acc aria-expanded="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="acc-{{ $key }}">{{ $title }}<span class="product-detail__span-49" aria-hidden="true">{{ $i === 0 ? '−' : '+' }}</span></button>
            <div class="product-detail__div-50 au-rich" id="acc-{{ $key }}" @if ($i) hidden @endif>{!! \App\Support\RichText::render($html) !!}</div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  @if (count($fbt) > 1 && Route::has('cart.add-many'))
    @php
        // The total for every choice of ticked items (keyed by the variant ids, sorted), so the
        // script shows exact, correctly formatted totals.
        $ids = array_column($fbt, 'variantId');
        $totals = [];
        for ($mask = 1; $mask < (1 << count($fbt)); $mask++) {
            $pick = array_values(array_filter($fbt, fn ($f, $k) => $mask & (1 << $k), ARRAY_FILTER_USE_BOTH));
            $key = collect($pick)->pluck('variantId')->sort()->implode(',');
            $totals[$key] = price(\App\Support\Money::ofMinor(array_sum(array_column($pick, 'minor')), config('store.base_currency')));
        }
        $all = collect($ids)->sort()->implode(',');
    @endphp
    <section class="product-detail__section-53" data-fbt data-add-many="{{ store_route('cart.add-many') }}" data-totals='@json($totals)' data-count-label="{{ __('aurelle.product_detail.bundle_total_for_fbtcount', ['fbtCount' => '%']) }}">
      <h2 class="product-detail__h-54">{{ __('aurelle.product_detail.frequently_bought_together') }}</h2>
      <div class="product-detail__div-55">
        <div class="product-detail__div-56">
          @foreach ($fbt as $i => $f)
            <div class="product-detail__div-57">
              @if ($i)<span class="product-detail__span-58">+</span>@endif
              <button class="product-detail__button-59" type="button" data-fbt-item="{{ $f['variantId'] }}" aria-pressed="true" style="border-color:#222634;opacity:1">
                <span class="product-detail__span-60" style="background-image:{{ $f['bg'] }}"></span>
                <span class="product-detail__span-61">{{ $f['name'] }}</span>
                <span class="product-detail__span-62">{{ $f['priceStr'] }}<span class="product-detail__span-63" style="background:#222634">✓</span></span>
              </button>
            </div>
          @endforeach
        </div>
        <div class="product-detail__div-64">
          <div class="product-detail__div-65" data-fbt-count>{{ __('aurelle.product_detail.bundle_total_for_fbtcount', ['fbtCount' => count($fbt)]) }}</div>
          <div class="product-detail__div-66" data-fbt-total>{{ $totals[$all] }}</div>
          <button class="product-detail__button-67" type="button" data-fbt-add>{{ __('aurelle.product_detail.add_selected_to_bag') }}</button>
        </div>
      </div>
    </section>
  @endif

  @include('storefront.products.reviews')

  @if ($related->isNotEmpty())
    <section class="product-detail__section-91">
      <h2 class="product-detail__h-92">{{ __('aurelle.product_detail.you_may_also_love') }}</h2>
      <div class="product-detail__div-93">
        @foreach ($related->take(4) as $item)<x-store.product-card :p="\App\Support\Themes\AurelleCards::card($item)" />@endforeach
      </div>
    </section>
  @endif
</main>
<div class="product-detail__div-94" data-v="m" data-sticky-buy @unless ($variant->isPurchasable()) hidden @endunless>
  <div class="product-detail__div-95"><div class="product-detail__div-96">{{ $product->name }}</div><div class="product-detail__div-97" data-price>{{ price($variant->price) }}</div></div>
  <button class="product-detail__button-98" type="button" data-add="{{ $variant->id }}" data-qty-from="[data-qty-value]" data-add-main>{{ __('aurelle.product_detail.add_to_bag') }}</button>
</div>
@endsection
