{{-- Hero: the slider (Content → Banners, placement Hero), the flash-sale tile (promo banner 1),
     the combo tile (promo banner 2) and the perks strip (theme texts). --}}
@php
    $slides = $home->slides();
    $saleTile = $home->promo(1);
    $comboTile = $home->promo(2);
    $saleEnds = $home->saleEnds()->toIso8601String();
    $units = $home->countdown();
    $freeOver = settings()->bool('shipping.free_enabled') && filled(settings()->get('shipping.free_threshold')) ? price(\App\Support\Money::of((string) settings()->get('shipping.free_threshold'), config('store.base_currency'))) : null;
@endphp
<section class="home-hero-section" data-screen-label="Home · Hero">
  <div class="home-hero__div-2">
    @if ($slides !== [])
    <div class="home-hero__div-3" data-hero style="background:{{ $slides[0]['bg'] }}" data-bgs='@json(array_column($slides, 'bg'))'>
      <div class="home-hero__div-4" data-glow="1"></div>
      @foreach ($slides as $i => $ps)
        <div class="home-hero__div-5" data-slide style="opacity:{{ $i === 0 ? 1 : 0 }};pointer-events:{{ $i === 0 ? 'auto' : 'none' }}" @if ($i) aria-hidden="true" @endif>
          <div class="home-hero__div-6" style="transform:translateY({{ $i === 0 ? '0px' : '18px' }})">
            @if ($ps['tag'])<span class="home-hero__span-7"><span class="home-hero__span-8"><svg class="home-hero__svg-9" viewBox="0 0 24 24"><path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4Z"></path><circle cx="7.5" cy="7.5" r="1.5"></circle></svg></span>{{ $ps['tag'] }}</span>@endif
            @if ($i === 0)<h1 class="home-hero__h-10">{{ $ps['h'] }}</h1>@else<h2 class="home-hero__h-10">{{ $ps['h'] }}</h2>@endif
            @if ($ps['sub'])<p class="home-hero__p-11">{{ $ps['sub'] }}</p>@endif
            <div class="home-hero__div-12">
              <a class="home-hero__button-13" data-btn href="{{ $ps['url'] }}">{{ $ps['cta'] }}<span class="home-hero__span-14"><svg class="home-hero__svg-15" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a>
              @if ($ps['fromStr'])<span class="home-hero__span-16"><span class="home-hero__span-17">{{ __('aurelle.home_hero.from') }}</span><span class="home-hero__span-18">{{ $ps['fromStr'] }}</span></span>@endif
            </div>
          </div>
          <div class="home-hero__div-19">
            <div class="home-hero__div-20"></div>
            <div class="home-hero__div-21" style="transform:scale({{ $i === 0 ? '1' : '1.08' }})">
              <div class="home-hero__div-22" data-kenburns="1" style="background-image:{{ $ps['img'] }}"></div>
            </div>
            @if ($ps['badge'])<div class="home-hero__div-23" data-float="1"><span class="home-hero__span-24"><span class="home-hero__span-25">{{ $ps['badgeTop'] }}</span><span class="home-hero__span-26">{{ $ps['badge'] }}</span></span></div>@endif
          </div>
        </div>
      @endforeach
      @if (count($slides) > 1)
      <div class="home-hero__div-27">
        <div class="home-hero__div-28">
          @foreach ($slides as $i => $ps)
            <button class="home-hero__button-29" type="button" data-dot="{{ $i }}" aria-label="{{ $ps['tag'] ?: $ps['h'] }}" style="width:{{ $i === 0 ? '48px' : '22px' }}"><span class="home-hero__span-30" style="width:0%;transition:none"></span></button>
          @endforeach
        </div>
        <div class="home-hero__div-31">
          <button class="home-hero__button-32" type="button" data-prev aria-label="{{ __('aurelle.home_hero.previous') }}"><svg class="home-hero__svg-33" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"></path></svg></button>
          <button class="home-hero__button-34" type="button" data-next aria-label="{{ __('aurelle.home_hero.next') }}"><svg class="home-hero__svg-35" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></button>
        </div>
      </div>
      @endif
    </div>
    @endif

    <div class="home-hero__div-36">
      <a class="home-hero__div-37" href="{{ $saleTile?->href() ?: store_route('offers') }}">
        <div class="home-hero__div-38" data-kenburns="1" @if ($saleTile?->image) style="background-image:{{ \App\Support\Themes\Aurelle::bg($saleTile->image, 'medium') }}" @endif></div>
        <div class="home-hero__div-39"></div>
        <div class="home-hero__div-40" data-glow="1"></div>
        <div class="home-hero__div-41">
          <div class="home-hero__div-42">
            <span class="home-hero__span-43"><svg class="home-hero__svg-44" viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"></path></svg>{{ $saleTile?->eyebrow ?: __('aurelle.home_hero.flash_sale') }}</span>
            @php [$l1, $l2] = $saleTile?->title ? \App\Support\Themes\Aurelle::pair($saleTile->title) : [__('aurelle.home_hero.up_to_40_off'), __('aurelle.home_hero.cult_favourites')]; @endphp
            <span class="home-hero__span-45">{{ $l1 }}@if ($l2)<br>{{ $l2 }}@endif</span>
          </div>
          <span class="home-hero__span-46"><svg class="home-hero__svg-47" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
        </div>
        <div class="home-hero__div-48" data-cd="{{ $saleEnds }}">
          <span class="home-hero__span-49">{{ __('aurelle.home_hero.ends_in') }}</span>
          <div class="home-hero__div-50">
            @foreach ($units as $u)
              <div class="home-hero__div-51"><div class="home-hero__div-52" data-cd-{{ $u['k'] }}>{{ $u['v'] }}</div><div class="home-hero__div-53">{{ $u['label'] }}</div></div>
            @endforeach
          </div>
        </div>
      </a>
      <a class="home-hero__div-54" href="{{ $comboTile?->href() ?: (Route::has('combos') ? store_route('combos') : store_route('shop')) }}">
        <div class="home-hero__div-55" @if ($comboTile?->image) style="background-image:{{ \App\Support\Themes\Aurelle::bg($comboTile->image, 'medium') }}" @endif></div>
        <div class="home-hero__div-56"></div>
        <span class="home-hero__span-57"><svg class="home-hero__svg-58" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"></rect><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"></path><path d="M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"></path></svg>{{ $comboTile?->eyebrow ?: __('aurelle.home_hero.gift_sets') }}</span>
        <span class="home-hero__span-59">{{ $comboTile?->title ?: __('aurelle.home_hero.combo_sets_save_up') }}</span>
        <span class="home-hero__span-60">{{ $comboTile?->button_label ?: __('aurelle.home_hero.shop_combototal_sets', ['comboTotal' => $home->comboCount()]) }}<svg class="home-hero__svg-61" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
      </a>
    </div>
  </div>
  <div class="home-hero__div-62">
    <div class="home-hero__div-63">
      @if ($freeOver)<div class="home-hero__div-64"><span class="home-hero__span-65"><svg class="home-hero__svg-66" viewBox="0 0 24 24"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg></span><span><strong class="home-hero__strong-67">{{ __('aurelle.home_hero.free_shipping') }}</strong> {{ __('aurelle.home_hero.over_freeshipstr', ['freeShipStr' => $freeOver]) }}</span></div>@endif
      <div class="home-hero__div-68"><span class="home-hero__span-69"><svg class="home-hero__svg-70" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M2 12h20"></path><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg></span><span><strong class="home-hero__strong-71">{{ __('aurelle.home_hero.ships_to_60_countries') }}</strong> {{ __('aurelle.home_hero.duties_prepaid') }}</span></div>
      <div class="home-hero__div-72"><span class="home-hero__span-73"><svg class="home-hero__svg-74" viewBox="0 0 24 24"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg></span><span><strong class="home-hero__strong-75">{{ __('aurelle.home_hero.100_authentic') }}</strong> {{ __('aurelle.home_hero.sourced_direct') }}</span></div>
      <div class="home-hero__div-76"><span class="home-hero__span-77"><svg class="home-hero__svg-78" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"></rect><path d="M12 8v13"></path><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"></path><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"></path></svg></span><span><strong class="home-hero__strong-79">{{ __('aurelle.home_hero.free_samples') }}</strong> {{ __('aurelle.home_hero.with_every_order') }}</span></div>
    </div>
  </div>
</section>
