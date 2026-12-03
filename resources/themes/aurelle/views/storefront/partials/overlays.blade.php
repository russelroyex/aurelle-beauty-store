{{-- The design's overlays, closed until js/theme.js opens them: phone menu, phone search,
     quick view and the bag drawer (its contents come from /cart/drawer when it opens). --}}
@php $c = $chrome; @endphp
  <div class="footer__div-88" data-nav-scrim hidden></div>
  <div class="footer__div-89" data-nav-panel hidden role="dialog" aria-modal="true" aria-label="{{ __('aurelle.header.menu') }}">
    <div class="footer__div-90">
      <img class="footer__img-91" src="{{ \App\Support\Themes\Aurelle::logo() }}" alt="{{ settings()->trans('general.store_name') }}">
      <button class="footer__button-92" type="button" aria-label="{{ __('aurelle.footer.close') }}" data-close-nav>×</button>
    </div>
    @foreach ($c['nav'] as $n)
      <a class="footer__button-93" data-btn href="{{ $n['url'] }}" style="color:{{ $n['sale'] ? '#9E4E5D' : '#222634' }}">{{ $n['label'] }}<span class="footer__span-94">→</span></a>
    @endforeach
    @if (count($c['locales']) > 1)
      <label class="footer__label-95">{{ __('aurelle.header.language') }}
        <select class="footer__select-96" data-language>
          @foreach ($c['locales'] as $loc)<option value="{{ $loc['url'] }}" @selected($loc['code'] === app()->getLocale())>{{ $loc['label'] }}</option>@endforeach
        </select>
      </label>
    @endif
    @if (count($c['currencies']) > 1)
      <label class="footer__label-95">{{ __('aurelle.footer.currency') }}
        <select class="footer__select-96" data-currency>
          @foreach ($c['currencies'] as $cur)<option value="{{ $cur['k'] }}" @selected($cur['k'] === $c['currency'])>{{ $cur['label'] }}</option>@endforeach
        </select>
      </label>
    @endif
  </div>

  <div class="footer__div-97" data-msearch-scrim hidden></div>
  <div class="footer__div-98" data-msearch hidden role="dialog" aria-modal="true" aria-label="{{ __('aurelle.header.search') }}">
    <div class="footer__div-99" data-search-box>
      <div class="footer__div-100">
        <svg class="footer__svg-101" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7.5"></circle><path d="m20.5 20.5-4.2-4.2"></path></svg>
        <input class="footer__input-102" type="search" name="q" autocomplete="off" data-search-input placeholder="{{ __('aurelle.footer.search_products_brands_ingredients') }}">
        <button class="footer__button-103" type="button" aria-label="{{ __('aurelle.footer.close_search') }}" data-close-search>×</button>
      </div>
      <div data-search-empty>
        @if ($c['trending'])
          <div class="footer__div-104">{{ __('aurelle.footer.trending_searches') }}</div>
          <div class="footer__div-105">
            @foreach ($c['trending'] as $term)
              <button class="footer__button-106" type="button" data-search-term="{{ $term }}">{{ $term }}</button>
            @endforeach
          </div>
        @endif
      </div>
      <div data-search-results hidden>
        <div class="footer__div-107" data-search-count></div>
        <div class="footer__div-108" data-search-list></div>
        <div class="footer__div-115" data-search-none hidden></div>
        <a class="footer__button-116" data-btn data-search-all href="{{ store_route('search') }}">{{ __('aurelle.footer.see_all_results') }}</a>
      </div>
      <template data-search-row>
        <a class="footer__button-109" data-btn href="#">
          <span class="footer__span-110"></span>
          <span class="footer__span-111"><span class="footer__span-112"></span><span class="footer__span-113"></span></span>
          <span class="footer__span-114"></span>
        </a>
      </template>
    </div>
  </div>

  <div class="footer__div-117" data-quick-box hidden role="dialog" aria-modal="true"></div>

  <div class="footer__div-134" data-cart-scrim hidden></div>
  <aside class="sidebar__aside-313" data-cart-drawer hidden role="dialog" aria-modal="true" aria-label="{{ __('aurelle.sidebar.your_bag') }}"></aside>
