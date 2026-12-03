{{-- Top bar, header (desktop + phone) and mega menus — markup from the design (layout__ / header__). --}}
@php
    $c = $chrome;
    $user = $c['user'];
    $search = $c['trending'][0] ?? '';
@endphp
@if ($c['announcements'] || count($c['currencies']) > 1)
  <div class="layout__div-2">
    <div class="layout__div-3">
      <div class="layout__div-4" data-announcements>
        @if (count($c['announcements']) > 1)<button class="layout__button-5" type="button" aria-label="{{ __('aurelle.layout.previous') }}" data-ann-prev><svg class="layout__svg-6" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"></path></svg></button>@endif
        @foreach ($c['announcements'] as $i => $message)
          <span class="layout__span-7" @if ($i > 0) hidden @endif data-ann="{{ $i }}">{{ $message }}</span>
        @endforeach
        @if (count($c['announcements']) > 1)<button class="layout__button-8" type="button" aria-label="{{ __('aurelle.layout.next') }}" data-ann-next><svg class="layout__svg-9" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"></path></svg></button>@endif
      </div>
      @if (count($c['currencies']) > 1)
        <label class="layout__label-10" data-v="d">{{ __('aurelle.layout.currency') }}
          <select class="layout__select-11" data-currency>
            @foreach ($c['currencies'] as $cur)<option class="layout__option-12" value="{{ $cur['k'] }}" @selected($cur['k'] === $c['currency'])>{{ $cur['label'] }}</option>@endforeach
          </select>
        </label>
      @endif
    </div>
  </div>
@endif

  <div class="layout__div-13" data-progress="1"></div>
  <header class="header-section" data-header>
      <div class="header__div-2" data-v="d">
          <a class="header__div-3" href="{{ store_route('home') }}" aria-label="{{ settings()->trans('general.store_name') }}">
            <img class="header__img-4" src="{{ \App\Support\Themes\Aurelle::logo() }}" alt="{{ __('aurelle.header.aurelle_beauty_atelier_worldwide') }}" width="193" height="44">
          </a>
          <div class="header__div-5" data-search-box>
            <label class="header__label-6">
              <span class="header__span-7"><svg class="header__svg-8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.8-3.8"></path></svg></span>
              <input class="header__input-9" type="search" name="q" autocomplete="off" data-search-input placeholder="{{ __('aurelle.header.search_placeholder', ['term' => $search ?: __('aurelle.header.search_default')]) }}" aria-label="{{ __('aurelle.header.search_products') }}">
              <button class="header__button-10" type="button" aria-label="{{ __('aurelle.header.clear') }}" data-search-clear hidden>×</button>
              <span class="header__span-11">
                <span class="header__span-12">⌘</span>
                <span class="header__span-13">K</span>
              </span>
            </label>
              <div class="header__div-14" data-pop="1" data-search-drop hidden>
                <div data-search-empty>
                  @if ($c['trending'])
                    <div class="header__div-15">{{ __('aurelle.header.trending_now') }}</div>
                    <div class="header__div-16">
                      @foreach ($c['trending'] as $term)
                        <button class="header__button-17" type="button" data-search-term="{{ $term }}">{{ $term }}</button>
                      @endforeach
                    </div>
                  @endif
                </div>
                <div data-search-results hidden>
                  <div class="header__div-18" data-search-count></div>
                  <div data-search-list></div>
                  <div class="header__div-25" data-search-none hidden></div>
                  <a class="header__button-26" data-btn data-search-all href="{{ store_route('search') }}">{{ __('aurelle.header.see_all_results') }}</a>
                </div>
                <template data-search-row>
                  <a class="header__button-19" data-btn href="#">
                    <span class="header__span-20"></span>
                    <span class="header__span-21"><span class="header__span-22"></span><span class="header__span-23"></span></span>
                    <span class="header__span-24"></span>
                  </a>
                </template>
              </div>
          </div>
          <div class="header__div-27">
            @if (count($c['locales']) > 1)
              <label class="header__label-28">
                <svg class="header__svg-29" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3Z"></path></svg>
                <select class="header__select-30" aria-label="{{ __('aurelle.header.language') }}" data-language>
                  @foreach ($c['locales'] as $loc)<option value="{{ $loc['url'] }}" @selected($loc['code'] === app()->getLocale())>{{ $loc['label'] }}</option>@endforeach
                </select>
              </label>
            @endif
            <div class="header__div-31">
              <span class="header__span-32" data-user-menu>
              @if (! $user)
                <a class="header__button-33" data-btn href="{{ store_route('login') }}" aria-label="{{ __('aurelle.header.sign_in') }}" title="{{ __('aurelle.header.sign_in') }}"><svg class="header__svg-34" viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></a>
              @else
                <button class="header__button-35" type="button" aria-label="{{ __('aurelle.header.account_menu') }}" aria-expanded="false" data-user-toggle><span class="header__span-36">{{ $user['initials'] }}<span class="header__span-37"></span></span><span class="header__span-38"><span class="header__span-39">{{ __('aurelle.header.hi') }}</span><span class="header__span-40">{{ $user['first'] }}</span></span><svg class="header__svg-41" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"></path></svg></button>
                <div class="header__div-42" data-pop="1" data-user-drop hidden>
                  <span class="header__span-43"></span>
                  <div class="header__div-44"><span class="header__span-45">{{ $user['initials'] }}</span><span class="header__span-46"><span class="header__span-47">{{ $user['name'] }}</span>@if ($user['points'] !== null)<span class="header__span-48">{{ __('aurelle.header.tier_points', ['tier' => $user['tier'], 'points' => number_format($user['points'])]) }}</span>@endif</span></div>
                  <a class="header__button-49" data-btn href="{{ store_route('account.dashboard') }}"><span class="header__span-50"><svg class="header__svg-51" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"></rect><rect x="14" y="3" width="7" height="5" rx="1"></rect><rect x="14" y="12" width="7" height="9" rx="1"></rect><rect x="3" y="16" width="7" height="5" rx="1"></rect></svg></span>{{ __('aurelle.header.my_account') }}</a>
                  <a class="header__button-52" data-btn href="{{ store_route('account.orders') }}"><span class="header__span-53"><svg class="header__svg-54" viewBox="0 0 24 24"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path></svg></span>{{ __('aurelle.header.orders') }}</a>
                  <a class="header__button-55" data-btn href="{{ store_route('track-order') }}"><span class="header__span-56"><svg class="header__svg-57" viewBox="0 0 24 24"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg></span>{{ __('aurelle.header.order_tracking') }}</a>
                  <a class="header__button-58" data-btn href="{{ Route::has('account.wishlist') ? store_route('account.wishlist') : store_route('wishlist') }}"><span class="header__span-59"><svg class="header__svg-60" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg></span>{{ __('aurelle.header.wishlist') }}</a>
                  <a class="header__button-61" data-btn href="{{ store_route('account.profile') }}"><span class="header__span-62"><svg class="header__svg-63" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"></path></svg></span>{{ __('aurelle.header.settings') }}</a>
                  <form method="POST" action="{{ store_route('logout') }}">@csrf<button class="header__button-67" type="submit"><span class="header__span-68"><svg class="header__svg-69" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5"></path><path d="M21 12H9"></path></svg></span>{{ __('aurelle.header.sign_out') }}</button></form>
                </div>
              @endif
              </span>
              <span class="header__span-70"></span>
              <a class="header__button-71" data-btn href="{{ store_route('wishlist') }}" aria-label="{{ __('aurelle.header.wishlist') }}">
                <svg class="header__svg-72" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>
                <span class="header__span-73" data-wish-count>{{ $c['wishCount'] }}</span>
              </a>
              <button class="header__button-74" type="button" data-open-cart>
                <svg class="header__svg-75" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                <span class="header__span-76"><span class="header__span-77">{{ __('aurelle.header.bag') }}</span><span class="header__span-78" data-cart-sub>{{ $c['subStr'] }}</span></span>
                <span class="header__span-79" data-cart-count>{{ $c['cartCount'] }}</span>
              </button>
            </div>
          </div>
        <nav class="header__nav-80" style="grid-column:1 / -1;grid-row:2" aria-label="{{ __('aurelle.header.main_menu') }}" data-nav>
          <span class="header__span-81" data-nav-ind></span>
          @foreach ($c['nav'] as $i => $n)
            <a class="header__button-82" data-btn href="{{ $n['url'] }}" @if ($n['blank']) target="_blank" rel="noopener" @endif style="color:{{ $n['sale'] ? '#9E4E5D' : '#222634' }}" @if ($n['mega']) data-mega="{{ $i }}" aria-haspopup="true" @endif>
              @if ($n['sale'])<span class="header__span-83" data-pulse="1"></span>@endif
              {{ $n['label'] }}
              @if ($n['new'])<span class="header__span-84">{{ __('aurelle.header.new') }}</span>@endif
              @if ($n['mega'])<svg class="header__svg-85" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"></path></svg>@endif
              @if ($n['active'])<span class="header__span-86"></span>@endif
            </a>
          @endforeach
        </nav>
      </div>
      @foreach ($c['nav'] as $i => $n)
        @continue(! $n['mega'])
        <div class="header__div-87" data-v="d" data-mega-panel="{{ $i }}" hidden>
          <div class="header__div-88" data-pop="1">
            @foreach ($n['mega'] as $col)
              <div>
                <div class="header__div-89">{{ $col['title'] }}</div>
                <div class="header__div-90">
                  @foreach ($col['links'] as $l)
                    <a class="header__button-91" data-btn href="{{ $l['url'] }}">{{ $l['label'] }}</a>
                  @endforeach
                </div>
              </div>
            @endforeach
            @foreach ($n['tiles'] as $t)
              <a class="header__div-92" href="{{ $t['url'] }}">
                <div class="header__div-93">
                  <div class="header__div-94" style="background-image:{{ $t['bg'] }}"></div>
                </div>
                <div class="header__div-95">{{ $t['title'] }}</div>
                <div class="header__div-96">{{ __('aurelle.header.shop_now') }}</div>
              </a>
            @endforeach
          </div>
        </div>
      @endforeach
      <div class="header__div-97" data-v="m">
        <div class="header__div-98">
          <button class="header__button-99" type="button" aria-label="{{ __('aurelle.header.menu') }}" data-open-nav><svg class="header__svg-100" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h10"></path></svg></button>
          <button class="header__button-101" type="button" aria-label="{{ __('aurelle.header.search') }}" data-open-search><svg class="header__svg-102" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7.5"></circle><path d="m20.5 20.5-4.2-4.2"></path></svg></button>
        </div>
        <a class="header__div-103" href="{{ store_route('home') }}"><img class="header__img-104" src="{{ \App\Support\Themes\Aurelle::logo() }}" alt="{{ settings()->trans('general.store_name') }}" width="140" height="32"></a>
        <div class="header__div-105">
          <button class="header__button-106" type="button" aria-label="{{ __('aurelle.header.bag') }}" data-open-cart>
            <svg class="header__svg-107" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            <span class="header__span-108" data-cart-count>{{ $c['cartCount'] }}</span>
          </button>
        </div>
      </div>
  </header>
