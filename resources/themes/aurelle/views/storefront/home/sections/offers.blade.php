{{-- Offers of the week: promo banners 3, 4 and 5 (Content → Banners). Each banner: eyebrow =
     the label, title = the headline, text = "description | big | small 1 | small 2 | code",
     button and link, picture. A banner that is missing or hidden leaves its card out. --}}
@php
    // The design's class numbers for card 1, 2 and 3, and each card's badge icon.
    $cards = [
        3 => ['n' => [11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33], 'icon' => '<path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05Z"></path>'],
        4 => ['n' => [34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51, 52, 53, 57, 58, 59], 'icon' => '<path d="M12 3l1.9 4.6L19 8.2l-3.8 3.3 1.1 5L12 14l-4.3 2.5 1.1-5L5 8.2l5.1-.6Z"></path>'],
        5 => ['n' => [60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70, 71, 72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82], 'icon' => '<rect x="3" y="8" width="18" height="4" rx="1"></rect><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"></path>'],
    ];
    $offers = collect([3, 4, 5])->mapWithKeys(fn ($p) => [$p => $home->offer($p)])->filter();
@endphp
@if ($offers->isNotEmpty())
<section class="home-offers-section" data-reveal="1" data-screen-label="Home · Offers">
  <div class="home-offers__div-2">
    <div class="home-offers__div-3"><div class="home-offers__div-4"><span class="home-offers__span-5"></span>{{ __('aurelle.home_offers.deals_of_the_week') }}</div><h2 class="home-offers__h-6">{{ __('aurelle.home_offers.offers_you_ll') }} <em class="home-offers__em-7">{{ __('aurelle.home_offers.actually_use') }}</em></h2></div>
    <a class="home-offers__button-8" data-btn href="{{ store_route('offers') }}">{{ __('aurelle.home_offers.all_offers') }}<svg class="home-offers__svg-9" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
  </div>
  <div class="home-offers__div-10">
    @foreach ($offers as $pos => $o)
      @php [$card, $shine, $top, $row, $badge, $badgeIc, $badgeSvg, $big, $bigN, $bigS, $glow, $float, $pic, $deco, $deco1, $deco2, $body, $title, $desc, $foot, $btn, $btnIc, $btnSvg] = $cards[$pos]['n']; $c = fn ($kind, $n) => 'home-offers__'.$kind.'-'.$n; @endphp
      <div data-reveal="1" data-reveal-delay="{{ ($pos - 3) * 120 }}">
        <div class="{{ $c('div', $card) }}" data-tilt="1">
          <div class="{{ $c('div', $shine) }}" data-shine="1"></div>
          <div class="{{ $c('div', $top) }}">
            <div class="{{ $c('div', $row) }}">
              <span class="{{ $c('span', $badge) }}"><span class="{{ $c('span', $badgeIc) }}"><svg class="{{ $c('svg', $badgeSvg) }}" viewBox="0 0 24 24">{!! $cards[$pos]['icon'] !!}</svg></span>{{ $o['b']->eyebrow }}</span>
              @if ($o['big'] !== '')<span class="{{ $c('span', $big) }}"><span class="{{ $c('span', $bigN) }}">{{ $o['big'] }}</span><span class="{{ $c('span', $bigS) }}"><span>{{ $o['small1'] }}</span><span>{{ $o['small2'] }}</span></span></span>@endif
            </div>
            <div class="{{ $c('div', $glow) }}"></div>
            <div class="{{ $c('div', $float) }}" data-float="1"><div class="{{ $c('div', $pic) }}" @if ($o['img']) style="background-image:{{ $o['img'] }}" @endif></div></div>
          </div>
          <div class="{{ $c('div', $deco) }}">
            <span class="{{ $c('span', $deco1) }}"></span>
            <span class="{{ $c('span', $deco2) }}"></span>
          </div>
          <div class="{{ $c('div', $body) }}">
            <div class="{{ $c('div', $title) }}">{{ $o['b']->title }}</div>
            @if ($o['desc'] !== '')<div class="{{ $c('div', $desc) }}">{{ $o['desc'] }}</div>@endif
            <div class="{{ $c('div', $foot) }}">
              @if ($o['code'] !== '')
                <span class="home-offers__span-54"><span class="home-offers__span-55">{{ $o['code'] }}</span><button class="home-offers__button-56" type="button" data-copy="{{ $o['code'] }}" data-copied="{{ __('aurelle.home_offers.copied') }}" data-copied-toast="{{ __('aurelle.home_offers.code_copied', ['code' => $o['code']]) }}">{{ __('aurelle.home_offers.copy_code') }}</button></span>
              @else
                <span></span>
              @endif
              <a class="{{ $c('button', $btn) }}" data-btn href="{{ $o['url'] }}">{{ $o['b']->button_label ?: __('aurelle.home_offers.shop') }}<span class="{{ $c('span', $btnIc) }}"><svg class="{{ $c('svg', $btnSvg) }}" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a>
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</section>
@endif
