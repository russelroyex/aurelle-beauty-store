{{-- New arrivals: the ten newest products, in a rail with arrows (js/sliders.js). --}}
@php $items = $home->newArrivals(); @endphp
@if ($items !== [])
<section class="home-new-arrivals-section" data-reveal="1" data-screen-label="Home · New Arrivals" data-rail-box>
  <div class="home-new-arrivals__div-2">
    <div>
      <div class="home-new-arrivals__div-3">{{ __('aurelle.home_new_arrivals.just_landed') }}</div>
      <h2 class="home-new-arrivals__h-4">{{ __('aurelle.home_new_arrivals.new_arrivals') }}</h2>
    </div>
    <div class="home-new-arrivals__div-5">
      <button class="home-new-arrivals__button-6" type="button" data-rail-prev aria-label="{{ __('aurelle.home_new_arrivals.previous') }}"><svg class="home-new-arrivals__svg-7" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"></path></svg></button>
      <button class="home-new-arrivals__button-8" type="button" data-rail-next aria-label="{{ __('aurelle.home_new_arrivals.next') }}"><svg class="home-new-arrivals__svg-9" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"></path></svg></button>
    </div>
  </div>
  <div class="home-new-arrivals__div-10" data-rail>
    @foreach ($items as $item)
      <div class="home-new-arrivals__div-11"><x-store.product-card :p="$item" /></div>
    @endforeach
  </div>
</section>
@endif
