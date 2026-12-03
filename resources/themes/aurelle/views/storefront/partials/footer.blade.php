{{-- Footer — markup from the design (footer__). Trust strip: menu footer-trust; columns: menus
     footer-shop, footer-care, footer-brand; blurb, contact and social links: Settings. --}}
@php
    $c = $chrome;
    $trustIcons = [
        '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10Z"></path><path d="M2 21c0-3 1.9-5.4 5.1-6C9.5 14.5 12 13 13 12"></path>',
        '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path>',
        '<path d="M10 2v7.31M14 9.3V1.99M8.5 2h7M14 9.3a6.5 6.5 0 1 1-4 0"></path>',
        '<path d="M7 19H4.8a1.8 1.8 0 0 1-1.6-2.7L7.2 9.5"></path><path d="M11 19h8.2a1.8 1.8 0 0 0 1.6-2.7l-1.2-2.1"></path><path d="m14 16-3 3 3 3"></path><path d="M8.3 13.6 7.2 9.5 3.1 10.6"></path><path d="m9.3 5.5 1.1-1.9a1.8 1.8 0 0 1 3.1 0l4.1 7"></path><path d="m13.4 9.5 4.1 1.1 1.1-4.1"></path>',
        '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle>',
        '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path>',
    ];
    // The strip runs twice its length so the loop is seamless (the design repeats its six items).
    $trust = $c['trust'] ? array_merge($c['trust'], $c['trust']) : [];
    $n = 7;   // the design numbers each item's three classes in steps of four from footer__span-7
@endphp
  <footer class="footer-section" style="margin-top:{{ View::hasSection('footer_home') ? 'clamp(56px,7vw,96px)' : '40px' }}">
    <div class="footer__div-2">
      <div class="footer__div-3" data-glow="1"></div>
      <div class="footer__div-4" data-glow="1"></div>
      @if ($trust)
      <div class="footer__div-5">
        <div class="footer__div-6" data-marquee="1">@foreach ($trust as $i => $label)@php $k = $n + ($i % 12) * 4; @endphp<span class="footer__span-{{ $k }}"><span class="footer__span-{{ $k + 1 }}"><svg class="footer__svg-{{ $k + 2 }}" viewBox="0 0 24 24">{!! $trustIcons[$i % count($trustIcons)] !!}</svg></span>{{ $label }}<span class="footer__span-{{ $k + 3 }}">✦</span></span>@endforeach</div>
      </div>
      @endif
      <div class="footer__div-55">
        <div class="footer__div-56">
          <a class="footer__div-57" href="{{ store_route('home') }}"><img class="footer__img-58" src="{{ \App\Support\Themes\Aurelle::logo() }}" alt="{{ __('aurelle.footer.aurelle_beauty_atelier_worldwide') }}" loading="lazy"></a>
          <p class="footer__p-59">{{ $c['contact']['tagline'] ?: __('aurelle.footer.an_international_beauty_atelier') }}</p>
          <div class="footer__div-60">
            @if ($c['contact']['chat'])<a class="footer__button-61" data-btn href="{{ $c['contact']['chat'] }}" target="_blank" rel="noopener"><span class="footer__span-62"><svg class="footer__svg-63" viewBox="0 0 24 24"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path></svg></span>{{ __('aurelle.footer.live_chat') }}</a>@endif
            @if ($c['contact']['email'])<a class="footer__button-64" data-btn href="mailto:{{ $c['contact']['email'] }}"><span class="footer__span-65"><svg class="footer__svg-66" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"></rect><path d="m22 7-10 6L2 7"></path></svg></span>{{ $c['contact']['email'] }}</a>@endif
            @if ($c['contact']['phone'])<a class="footer__button-67" data-btn href="tel:{{ preg_replace('/[^\d+]/', '', $c['contact']['phone']) }}" dir="ltr"><span class="footer__span-68"><svg class="footer__svg-69" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"></path></svg></span>{{ $c['contact']['phone'] }}</a>@endif
          </div>
        </div>
        @foreach ($c['footCols'] as $ci => $col)
          <div class="footer__div-70">
            <div class="footer__div-71"><span class="footer__span-72"><x-store.icon :name="['foot_bag', 'foot_care', 'foot_star'][$ci % 3]" /></span>{{ $col['t'] }}</div>
            @foreach ($col['l'] as $l)
              <a class="footer__button-73" data-btn href="{{ $l['url'] }}" @if ($l['blank']) target="_blank" rel="noopener" @endif>{{ $l['label'] }}<span class="footer__span-74"><svg class="footer__svg-75" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a>
            @endforeach
          </div>
        @endforeach
      </div>
      <div class="footer__div-76">
        <div class="footer__div-77">
          <span class="footer__span-78">{{ __('aurelle.footer.copyright', ['year' => now()->year, 'name' => settings()->trans('general.store_name')]) }}</span>
          <div class="footer__div-79">@foreach ($c['socials'] as $s)
            <span class="footer__span-80" data-tip><span class="footer__span-81" data-tip-text hidden>{{ $s['label'] }}<span class="footer__span-82"></span></span><a class="footer__button-83" data-btn href="{{ $s['url'] }}" target="_blank" rel="noopener" aria-label="{{ $s['label'] }}"><span class="footer__span-84" style="background-image:{{ $s['bg'] }}"></span></a></span>
          @endforeach</div>
        </div>
      </div>
    </div>
  </footer>

  <nav class="footer__nav-85" data-v="m" aria-label="{{ __('aurelle.footer.tab_bar') }}">
    @php
        $here = url()->current();
        $tabs = [
            ['label' => __('aurelle.footer.tab_home'), 'icon' => '⌂', 'url' => store_route('home')],
            ['label' => __('aurelle.footer.tab_shop'), 'icon' => '▦', 'url' => store_route('shop')],
            ['label' => __('aurelle.footer.tab_search'), 'icon' => '⌕', 'search' => true],
            ['label' => __('aurelle.footer.tab_saved'), 'icon' => '♡', 'url' => store_route('wishlist')],
            ['label' => __('aurelle.footer.tab_bag', ['count' => $c['cartCount']]), 'icon' => '◍', 'cart' => true],
        ];
    @endphp
    @foreach ($tabs as $b)
      @if (isset($b['url']))
        <a class="footer__button-86" data-btn href="{{ $b['url'] }}" style="color:{{ rtrim($here, '/') === rtrim($b['url'], '/') ? '#222634' : '#85838E' }}"><span class="footer__span-87">{{ $b['icon'] }}</span>{{ $b['label'] }}</a>
      @else
        <button class="footer__button-86" type="button" style="color:#85838E" @if (! empty($b['search'])) data-open-search @else data-open-cart data-cart-tab @endif><span class="footer__span-87">{{ $b['icon'] }}</span>{{ $b['label'] }}</button>
      @endif
    @endforeach
  </nav>
