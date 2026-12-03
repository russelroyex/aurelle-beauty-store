{{--
    The design's Shop screen, shared by /shop, the categories, New in, Sale and search.
    $title, $sub, $products (paginator), $facets, $brands, $sort, $category, $subcategories;
    $crumb (optional) is the middle breadcrumb. Filter links: App\Support\Themes\AurelleListing.
    "Load more" fetches the next page and adds its cards (js/pages.js); without the script it is
    an ordinary link to that page.
--}}
@php
    use App\Support\Themes\AurelleListing as L;
    $category ??= null;
    $subcategories ??= collect();
    $brands ??= collect();
    // (An empty result can be a plain collection: only Eloquent ones load relations.)
    if ($products->getCollection() instanceof \Illuminate\Database\Eloquent\Collection) { $products->getCollection()->loadMissing("brandRecord"); }
    $items = $products->getCollection()->map(fn ($p) => \App\Support\Themes\AurelleCards::card($p) + ['wishLabel' => '♡'])->all();
    $chips = L::chips($brands);
    $price = L::price();
    $stock = request()->boolean('in_stock');
    $sorts = ['featured' => __('aurelle.shop.most_popular'), 'newest' => __('aurelle.shop.newest'), 'rating' => __('aurelle.shop.best_rated'), 'price_asc' => __('aurelle.shop.price_low_to_high'), 'price_desc' => __('aurelle.shop.price_high_to_low')];
    $total = $products->total();
    $shown = min($total, $products->currentPage() * $products->perPage());
@endphp
<main class="shop-section" data-screen-label="Shop" data-listing>
  <div class="shop__div-2"><a class="shop__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.shop.home') }}</a><span>/</span>@if ($crumb ?? true)<a href="{{ store_route('shop') }}">{{ __('aurelle.shop.shop') }}</a><span>/</span>@endif<span class="shop__span-4">{{ $title }}</span></div>
  <div class="shop__div-5">
    <div>
      <h1 class="shop__h-6">{{ $title }}</h1>
      @if ($sub)<p class="shop__p-7">{{ $sub }}</p>@endif
    </div>
    <div class="shop__div-8">{{ trans_choice('aurelle.shop.resultcount_products', $total, ['resultCount' => number_format($total)]) }}</div>
  </div>
  <div class="shop__div-9">
    <button class="shop__button-10" type="button" data-open-filters data-v="m"><svg class="shop__svg-11" viewBox="0 0 24 24"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"></path><circle cx="16" cy="6" r="2"></circle><circle cx="10" cy="12" r="2"></circle><circle cx="18" cy="18" r="2"></circle></svg>{{ __('aurelle.shop.filters') }}</button>
    <div class="shop__div-12">
      @foreach ($chips as $ch)
        <a class="shop__button-13" data-btn href="{{ $ch['url'] }}" aria-label="{{ __('aurelle.shop.remove_filter', ['name' => $ch['label']]) }}">{{ $ch['label'] }} <span class="shop__span-14">×</span></a>
      @endforeach
      @if ($chips)<a class="shop__button-15" data-btn href="{{ L::clearUrl() }}">{{ __('aurelle.shop.clear_all') }}</a>@endif
    </div>
    <form class="shop__label-16" method="GET" action="{{ url()->current() }}" data-auto-submit>
      @foreach (\Illuminate\Support\Arr::except(request()->query(), ['sort', 'page']) as $k => $v)
        @foreach ((array) $v as $vv)<input type="hidden" name="{{ is_array($v) ? $k.'[]' : $k }}" value="{{ $vv }}">@endforeach
      @endforeach
      <label for="shop-sort">{{ __('aurelle.shop.sort') }}</label>
      <select id="shop-sort" class="shop__select-17" name="sort">
        @foreach ($sorts as $k => $label)<option value="{{ $k }}" @selected($sort === $k)>{{ $label }}</option>@endforeach
      </select>
      <noscript><button type="submit">{{ __('aurelle.shop.apply') }}</button></noscript>
    </form>
    <div class="shop__div-18" role="group" aria-label="{{ __('aurelle.shop.view') }}">
      <button class="shop__button-19" type="button" data-view="grid" aria-pressed="true" aria-label="{{ __('aurelle.shop.grid_view') }}" style="background:#222634;color:#F5F8FC"><svg class="shop__svg-20" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg></button>
      <button class="shop__button-21" type="button" data-view="list" aria-pressed="false" aria-label="{{ __('aurelle.shop.list_view') }}" style="background:transparent;color:#222634"><svg class="shop__svg-22" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path></svg></button>
    </div>
  </div>

  <div class="shop__div-23">
    <div class="shop__div-24" data-filters-scrim hidden></div>
    <aside class="sidebar-section" data-filters aria-label="{{ __('aurelle.sidebar.filters') }}">
      <div class="sidebar__div-2" data-v="m">
        <div class="sidebar__div-3">{{ __('aurelle.sidebar.filters') }}</div>
        <button class="sidebar__button-4" type="button" data-close-filters aria-label="{{ __('aurelle.sidebar.close') }}">×</button>
      </div>
      <div>
        <div class="sidebar__div-5">{{ __('aurelle.sidebar.category') }}</div>
        <div class="sidebar__div-6">
          @foreach (L::categories($facets, $category, $subcategories) as $o)
            <a class="sidebar__button-7" data-btn href="{{ $o['url'] }}" style="font-weight:{{ $o['on'] ? 500 : 400 }};color:{{ $o['on'] ? '#222634' : '#4A5064' }}" @if ($o['on']) aria-current="true" @endif><span>{{ $o['label'] }}</span><span class="sidebar__span-8">{{ $o['count'] }}</span></a>
          @endforeach
        </div>
      </div>
      <form method="GET" action="{{ url()->current() }}" data-auto-submit>
        @foreach (\Illuminate\Support\Arr::except(request()->query(), ['max', 'page']) as $k => $v)
          @foreach ((array) $v as $vv)<input type="hidden" name="{{ is_array($v) ? $k.'[]' : $k }}" value="{{ $vv }}">@endforeach
        @endforeach
        <label class="sidebar__div-9" for="shop-max">{{ __('aurelle.sidebar.price_up_to_maxpricestr', ['maxPriceStr' => $price['valueStr']]) }}</label>
        <input id="shop-max" class="sidebar__input-10" type="range" name="max" min="{{ $price['min'] }}" max="{{ $price['max'] }}" step="5" value="{{ $price['value'] }}" data-price-label="{{ __('aurelle.sidebar.price_up_to_maxpricestr', ['maxPriceStr' => '%']) }}" data-price-pattern="{{ $price['pattern'] }}">
        <div class="sidebar__div-11"><span>{{ $price['minStr'] }}</span><span>{{ $price['maxStr'] }}</span></div>
        <noscript><button type="submit">{{ __('aurelle.shop.apply') }}</button></noscript>
      </form>
      @if ($brands->isNotEmpty())
        <div>
          <div class="sidebar__div-12">{{ __('aurelle.sidebar.brand') }}</div>
          <div class="sidebar__div-13">
            @foreach (L::brands($facets, $brands) as $o)
              <a class="sidebar__button-14" data-btn href="{{ $o['url'] }}" aria-pressed="{{ $o['on'] ? 'true' : 'false' }}"><span class="sidebar__span-15" style="background:{{ $o['on'] ? '#222634' : 'transparent' }}">{{ $o['on'] ? '✓' : '' }}</span>{{ $o['label'] }}</a>
            @endforeach
          </div>
        </div>
      @endif
      @if ($skins = L::skins($facets))
        <div>
          <div class="sidebar__div-16">{{ __('aurelle.sidebar.skin_type') }}</div>
          <div class="sidebar__div-17">
            @foreach ($skins as $o)<a class="sidebar__button-18" data-btn href="{{ $o['url'] }}" aria-pressed="{{ $o['on'] ? 'true' : 'false' }}" style="{{ L::pill($o['on']) }}">{{ $o['label'] }}</a>@endforeach
          </div>
        </div>
      @endif
      @if ($concerns = L::concerns($facets))
        <div>
          <div class="sidebar__div-19">{{ __('aurelle.sidebar.concern') }}</div>
          <div class="sidebar__div-20">
            @foreach ($concerns as $o)<a class="sidebar__button-21" data-btn href="{{ $o['url'] }}" aria-pressed="{{ $o['on'] ? 'true' : 'false' }}" style="{{ L::pill($o['on']) }}">{{ $o['label'] }}</a>@endforeach
          </div>
        </div>
      @endif
      <div>
        <div class="sidebar__div-22">{{ __('aurelle.sidebar.rating') }}</div>
        <div class="sidebar__div-23">
          @foreach (L::ratings() as $o)
            <a class="sidebar__button-24" data-btn href="{{ $o['url'] }}" aria-pressed="{{ $o['on'] ? 'true' : 'false' }}">
              <span class="sidebar__span-25"><span class="sidebar__span-26" style="background:{{ $o['on'] ? '#222634' : 'transparent' }}"></span></span>
              @if ($o['stars'])<span class="sidebar__span-27">{{ $o['stars'] }}</span>@endif{{ $o['label'] }}
            </a>
          @endforeach
        </div>
      </div>
      <div>
        <div class="sidebar__div-28">{{ __('aurelle.sidebar.availability') }}</div>
        <a class="sidebar__button-29" data-btn href="{{ L::url(['in_stock' => $stock ? null : 1]) }}" role="switch" aria-checked="{{ $stock ? 'true' : 'false' }}">
          <span class="sidebar__span-30" style="background:{{ $stock ? '#222634' : '#CDD7E6' }}"><span class="sidebar__span-31" style="left:{{ $stock ? '21px' : '3px' }}"></span></span>{{ __('aurelle.sidebar.in_stock_only') }}
        </a>
      </div>
      <button class="sidebar__button-32" type="button" data-close-filters data-v="m">{{ trans_choice('aurelle.sidebar.show_resultcount_products', $total, ['resultCount' => number_format($total)]) }}</button>
    </aside>

    <div class="sidebar__div-33">
      @if ($items !== [])
        <div class="sidebar__div-34" data-grid>
          @foreach ($items as $item)<x-store.product-card :p="$item" />@endforeach
        </div>
        <div class="sidebar__div-35" data-list hidden>
          @foreach ($items as $p)@include('storefront.partials.list-row', ['p' => $p])@endforeach
        </div>
      @else
        <div class="sidebar__div-49">
          <div class="au-empty-ico"><x-store.icon name="flask" :size="30" :stroke="1.5" /></div>
          <div class="sidebar__div-50">{{ __('aurelle.sidebar.nothing_matches_yet') }}</div>
          <p class="sidebar__p-51">{{ __('aurelle.sidebar.try_widening_your_price') }}</p>
          <a class="sidebar__button-52" data-btn href="{{ L::clearUrl() }}">{{ __('aurelle.sidebar.clear_filters') }}</a>
        </div>
      @endif
      @if ($total > 0)
        <div class="sidebar__div-53" data-more-box>
          <div class="sidebar__div-54" data-shown-text="{{ __('aurelle.sidebar.showing_showncount_of_resultcount', ['shownCount' => '#', 'resultCount' => number_format($total)]) }}">{{ __('aurelle.sidebar.showing_showncount_of_resultcount', ['shownCount' => number_format($shown), 'resultCount' => number_format($total)]) }}</div>
          <div class="sidebar__div-55"><div class="sidebar__div-56" data-shown-bar style="width:{{ round($shown / max(1, $total) * 100) }}%"></div></div>
          @if ($products->hasMorePages())
            <a class="sidebar__button-57" data-btn data-more="{{ $products->nextPageUrl() }}" data-total="{{ $total }}" href="{{ $products->nextPageUrl() }}">{{ __('aurelle.sidebar.load_more') }}</a>
          @endif
        </div>
      @endif
    </div>
  </div>
</main>
