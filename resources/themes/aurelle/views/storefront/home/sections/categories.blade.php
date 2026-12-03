{{-- Shop by category: the first six top-level categories (Products → Categories), with their
     pictures and descriptions. Tile sizes are in css/extras.css. --}}
@php $tiles = $home->tiles(); @endphp
@if ($tiles !== [])
<section class="home-categories-section" data-reveal="1" data-screen-label="Home · Categories">
  <div class="home-categories__div-2">
    <div class="home-categories__div-3">
      <div class="home-categories__div-4"><span class="home-categories__span-5"></span>{{ __('aurelle.home_categories.shop_by_category') }}</div>
      <h2 class="home-categories__h-6">{{ __('aurelle.home_categories.find_your') }} <em class="home-categories__em-7">{{ __('aurelle.home_categories.ritual') }}</em></h2>
    </div>
    <a class="home-categories__button-8" data-btn href="{{ store_route('shop') }}">{{ __('aurelle.home_categories.shop_everything') }}<svg class="home-categories__svg-9" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"></path></svg></a>
  </div>
  <div class="home-categories__div-10">
    @foreach ($tiles as $t)
      <div class="home-categories__div-11" data-reveal="1" data-reveal-delay="{{ $t['k'] * 80 }}">
        <a class="home-categories__button-12" data-btn href="{{ $t['url'] }}" style="background:{{ $t['bg'] }}">
          <span class="home-categories__span-13"></span>
          <span class="home-categories__span-14" data-shine="1"></span>
          <span class="home-categories__span-15">
            <span class="home-categories__span-16">
              <span class="home-categories__span-17" style="color:{{ $t['accent'] }}"><x-store.icon :name="$t['icon']" :size="22" :stroke="1.6" /></span>
              <span class="home-categories__span-18"><svg class="home-categories__svg-19" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"></path></svg></span>
            </span>
            <span class="home-categories__span-20">{{ $t['label'] }}</span>
            @if ($t['tag'])<span class="home-categories__span-21">{{ $t['tag'] }}</span>@endif
            <span class="home-categories__span-22" style="color:{{ $t['accent'] }}">{{ $t['count'] }}</span>
          </span>
          <span class="home-categories__span-23" style="transform:rotate({{ $t['rot'] }})">
            <span class="home-categories__span-24" style="background-image:{{ $t['img'] }}"></span>
          </span>
        </a>
      </div>
    @endforeach
  </div>
</section>
@endif
