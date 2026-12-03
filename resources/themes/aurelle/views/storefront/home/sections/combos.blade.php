{{-- Combo packages (Products → Combo packages): live sets that can be bought, in a rail.
     "Add set" puts every product of the set in the bag (js/bag.js, data-combo). --}}
@php $bundles = $home->combos(); $max = collect($bundles)->max('save'); $total = $home->comboCount(); @endphp
@if ($bundles !== [])
<section class="home-combo-packages-section" data-reveal="1" data-screen-label="Home · Combo Packages" data-rail-box>
  <div class="home-combo-packages__div-2">
    <div class="home-combo-packages__div-3" data-glow="1"></div>
    <div class="home-combo-packages__div-4">
      <div class="home-combo-packages__div-5">
        <div class="home-combo-packages__div-6"><span class="home-combo-packages__span-7"></span>{{ __('aurelle.home_combo_packages.combo_packages') }}</div>
        <h2 class="home-combo-packages__h-8">{{ __('aurelle.home_combo_packages.rituals') }} <em class="home-combo-packages__em-9">{{ __('aurelle.home_combo_packages.better_together') }}</em></h2>
      </div>
      <div class="home-combo-packages__div-10">
        @if ($max > 0)<span class="home-combo-packages__span-11"><span class="home-combo-packages__span-12">{{ $max }}%</span> {{ __('aurelle.home_combo_packages.max_savings_vs_separately') }}</span>@endif
        <button class="home-combo-packages__button-13" type="button" data-rail-prev aria-label="{{ __('aurelle.home_combo_packages.previous') }}"><svg class="home-combo-packages__svg-14" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"></path></svg></button><button class="home-combo-packages__button-15" type="button" data-rail-next aria-label="{{ __('aurelle.home_combo_packages.next') }}"><svg class="home-combo-packages__svg-16" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></button>
      </div>
    </div>
    <div class="home-combo-packages__div-17" data-rail>
      @foreach ($bundles as $b)
        <div class="home-combo-packages__div-18">
          @include('storefront.combos.card', ['b' => $b])
        </div>
      @endforeach
    </div>
    @if (Route::has('combos'))
      <div class="home-combo-packages__div-42"><a class="home-combo-packages__button-43" data-btn href="{{ store_route('combos') }}">{{ __('aurelle.home_combo_packages.view_all_combos') }} <span class="home-combo-packages__span-44">{{ __('aurelle.home_combo_packages.combototal', ['comboTotal' => $total]) }}</span><span class="home-combo-packages__span-45"><svg class="home-combo-packages__svg-46" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a></div>
    @endif
  </div>
</section>
@endif
