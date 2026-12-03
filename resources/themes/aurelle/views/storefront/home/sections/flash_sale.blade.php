{{-- Flash sale: three products on sale, the countdown (Online Store → Theme content: "Flash sale
     ends"; empty = the end of each week) and the background picture (Theme content → Pictures). --}}
@php $minis = $home->saleMinis(); $units = $home->countdown(); $pic = \App\Support\Themes\AurelleOptions::picture('flash_sale_image_id'); @endphp
@if ($minis !== [])
<section class="home-flash-sale-section" data-reveal="1" data-screen-label="Home · Flash Sale">
  <div class="home-flash-sale__div-2">
    <div class="home-flash-sale__div-3" data-parallax="0.12" @if ($pic) style="background-image:{{ $pic }}" @endif></div>
    <div class="home-flash-sale__div-4"></div>
    <div class="home-flash-sale__div-5" data-glow="1"></div>
    <div class="home-flash-sale__div-6" data-glow="1"></div>
    <div class="home-flash-sale__div-7" aria-hidden="true">{{ __('aurelle.home_flash_sale.big_number') }}</div>
    <div class="home-flash-sale__div-8">
      <div class="home-flash-sale__div-9">
        <div class="home-flash-sale__div-10">
          <span class="home-flash-sale__span-11"><span class="home-flash-sale__span-12" data-pulse="1"></span><span class="home-flash-sale__span-13"></span></span>{{ __('aurelle.home_flash_sale.flash_sale_live_now') }}
        </div>
        <h2 class="home-flash-sale__h-14">{{ __('aurelle.home_flash_sale.up_to') }} <span class="home-flash-sale__span-15">{{ __('aurelle.home_flash_sale.40_off') }}</span><br>{{ __('aurelle.home_flash_sale.cult_favourites') }}</h2>
        <p class="home-flash-sale__p-16">{{ __('aurelle.home_flash_sale.serums_lip_colour_and') }}</p>
        <div class="home-flash-sale__div-17" data-cd="{{ $home->saleEnds()->toIso8601String() }}">
          @foreach ($units as $u)
            <div class="home-flash-sale__div-18">
              <span class="home-flash-sale__span-19"></span>
              <div class="home-flash-sale__div-20" data-cd-{{ $u['k'] }}>{{ $u['v'] }}</div>
              <div class="home-flash-sale__div-21">{{ $u['label'] }}</div>
            </div>
          @endforeach
        </div>
        <div class="home-flash-sale__div-22">
          <a class="home-flash-sale__button-23" data-btn data-magnet="1" href="{{ store_route('offers') }}">{{ __('aurelle.home_flash_sale.shop_the_sale') }}<span class="home-flash-sale__span-24"><svg class="home-flash-sale__svg-25" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a>
          <span class="home-flash-sale__span-26">{{ __('aurelle.home_flash_sale.no_code_needed_prices') }}</span>
        </div>
      </div>
      <div class="home-flash-sale__div-27">
        @foreach ($minis as $m)
          <div class="home-flash-sale__div-28" data-reveal="1" data-reveal-delay="{{ $m['delay'] }}">
            <a class="home-flash-sale__div-29" href="{{ $m['url'] }}">
              <div class="home-flash-sale__div-30">
                <div class="home-flash-sale__div-31" style="background-image:{{ $m['bg'] }}"></div>
                <span class="home-flash-sale__span-32">{{ $m['off'] }}</span>
              </div>
              <div class="home-flash-sale__div-33">
                <div class="home-flash-sale__div-34">{{ $m['brand'] }}</div>
                <div class="home-flash-sale__div-35">{{ $m['name'] }}</div>
                <div class="home-flash-sale__div-36"><span class="home-flash-sale__span-37">{{ $m['priceStr'] }}</span><span class="home-flash-sale__span-38">{{ $m['origStr'] }}</span></div>
                <div class="home-flash-sale__div-39"><div class="home-flash-sale__div-40" style="width:{{ $m['soldPct'] }}"></div></div>
                <div class="home-flash-sale__div-41"><span>{{ $m['soldTxt'] }}</span><span class="home-flash-sale__span-42">{{ __('aurelle.home_flash_sale.selling_fast') }}</span></div>
              </div>
            </a>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</section>
@endif
