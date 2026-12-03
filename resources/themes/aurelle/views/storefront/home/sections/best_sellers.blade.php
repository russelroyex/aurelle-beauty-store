{{-- Best sellers: the twelve products sold most (then most reviewed); the tabs filter them by
     top-level category in the page (js/sliders.js). --}}
@php $items = $home->bestSellers(); $tabs = $home->bestTabs($items); @endphp
@if ($items !== [])
<section class="home-best-sellers-section" data-reveal="1" data-screen-label="Home · Best Sellers" data-rail-box>
  <div class="home-best-sellers__div-2">
    <div>
      <div class="home-best-sellers__div-3">{{ __('aurelle.home_best_sellers.loved_by_120_000') }}</div>
      <h2 class="home-best-sellers__h-4">{{ __('aurelle.home_best_sellers.best_sellers') }}</h2>
    </div>
    <div class="home-best-sellers__div-5">
      <div class="home-best-sellers__div-6" role="tablist">
        @foreach ($tabs as $i => $t)
          <button class="home-best-sellers__button-7" type="button" role="tab" data-tab="{{ $t['id'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                  style="border:1px solid {{ $i === 0 ? '#222634' : 'rgba(205,215,230,.9)' }};background:{{ $i === 0 ? '#222634' : '#FFFFFF' }};color:{{ $i === 0 ? '#FFFFFF' : '#222634' }}"><span class="home-best-sellers__span-8" style="background:{{ $i === 0 ? '#F2B8C3' : '#FBE3DC' }};color:{{ $i === 0 ? '#222634' : '#B5606F' }}"><x-store.icon :name="$t['icon']" :size="14" :stroke="1.8" /></span>{{ $t['label'] }}</button>
        @endforeach
      </div>
      <div class="home-best-sellers__div-9">
        <button class="home-best-sellers__button-10" type="button" data-rail-prev aria-label="{{ __('aurelle.home_best_sellers.previous') }}"><svg class="home-best-sellers__svg-11" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"></path></svg></button>
        <button class="home-best-sellers__button-12" type="button" data-rail-next aria-label="{{ __('aurelle.home_best_sellers.next') }}"><svg class="home-best-sellers__svg-13" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></button>
      </div>
    </div>
  </div>
  <div class="home-best-sellers__div-14" data-rail>
    @foreach ($items as $item)
      <div class="home-best-sellers__div-15" data-cats="{{ implode(',', $item['cats']) }}">
        <x-store.product-card :p="$item" />
      </div>
    @endforeach
  </div>
  <div class="home-best-sellers__div-16">
    <a class="home-best-sellers__button-17" data-btn href="{{ store_route('shop', ['sort' => 'rating']) }}">{{ __('aurelle.home_best_sellers.view_all_best_sellers') }}<span class="home-best-sellers__span-18"><svg class="home-best-sellers__svg-19" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a>
  </div>
</section>
@endif
