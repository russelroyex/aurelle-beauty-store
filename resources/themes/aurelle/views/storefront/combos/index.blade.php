{{-- Combo packages (the design's Combo Packages screen): every live set, filtered by category in
     the page (js/sliders.js tabs). "Add combo to bag" adds the whole set (data-combo); the bag
     gives the combo price while the set is complete. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.combo_packages.combo_packages'))
@section('body_class', 'page-combos')

@section('content')
@php $cards = $combos->map(fn ($c) => \App\Support\Themes\AurelleHome::comboCard($c) + ['ok' => $c->isAvailable()])->values(); @endphp
<main class="combo-packages-section" data-screen-label="Combo Packages" data-rail-box>
  <div class="combo-packages__div-2"><a class="combo-packages__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.combo_packages.home') }}</a><span>/</span><span class="combo-packages__span-4">{{ __('aurelle.combo_packages.combo_packages') }}</span></div>
  <div class="combo-packages__div-5">
    <div class="combo-packages__div-6" data-glow="1"></div>
    <div class="combo-packages__div-7">
      <div class="combo-packages__div-8">{{ trans_choice('aurelle.combo_packages.combo_packages_combototal_sets', $cards->count(), ['comboTotal' => $cards->count()]) }}</div>
      <h1 class="combo-packages__h-9">{{ __('aurelle.combo_packages.rituals') }} <em class="combo-packages__em-10">{{ __('aurelle.combo_packages.better_together') }}</em></h1>
    </div>
    <p class="combo-packages__p-11">{{ __('aurelle.combo_packages.full_size_products_curated') }}</p>
  </div>
  @if ($tabs->count() > 1)
    <div class="combo-packages__div-12" role="tablist">
      @foreach (collect([['id' => 'all', 'label' => __('aurelle.home_best_sellers.all'), 'icon' => 'grid']])->concat($tabs->values()->map(fn ($c, $k) => ['id' => (string) $c->id, 'label' => $c->name, 'icon' => 'cat_'.($k % 6)])) as $i => $t)
        <button class="combo-packages__button-13" type="button" role="tab" data-tab="{{ $t['id'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" style="border:1px solid {{ $i === 0 ? '#222634' : 'rgba(205,215,230,.9)' }};background:{{ $i === 0 ? '#222634' : '#FFFFFF' }};color:{{ $i === 0 ? '#FFFFFF' : '#222634' }}"><span class="combo-packages__span-14" style="background:{{ $i === 0 ? '#F2B8C3' : '#FBE3DC' }};color:{{ $i === 0 ? '#222634' : '#B5606F' }}"><x-store.icon :name="$t['icon']" :size="14" :stroke="1.8" /></span>{{ $t['label'] }}</button>
      @endforeach
    </div>
  @endif
  @if ($cards->isEmpty())
    <div class="au-empty"><div class="au-empty-ico" aria-hidden="true"><x-store.icon name="foot_bag" :size="30" :stroke="1.5" /></div><h2 class="au-h3">{{ __('aurelle.combo_packages.none') }}</h2><a class="au-btn" href="{{ store_route('shop') }}">{{ __('aurelle.bag.start_shopping') }} →</a></div>
  @endif
  <div class="combo-packages__div-15" data-rail>
    @foreach ($cards as $i => $b)
      <div data-reveal="1" data-reveal-delay="{{ ($i % 3) * 140 }}" data-cats="{{ $b['category'] }}">
        <div class="combo-packages__div-16">
          <div class="combo-packages__div-17">
            <div class="combo-packages__div-18" style="background-image:{{ $b['img0'] }}"></div>
            <div class="combo-packages__div-19" style="background-image:{{ $b['img1'] }}"></div>
            <div class="combo-packages__div-20" style="background-image:{{ $b['img2'] }}"></div>
            @if ($b['save'] > 0)<span class="combo-packages__span-21">{{ __('aurelle.combo_packages.save_savepct', ['savePct' => $b['savePct']]) }}</span>@endif
            <span class="combo-packages__span-22">{{ trans_choice('aurelle.combo_packages.count_full_size_products', $b['count'], ['count' => $b['count']]) }}</span>
          </div>
          <div class="combo-packages__div-23">
            @if ($b['tag'])<div class="combo-packages__div-24">{{ $b['tag'] }}</div>@endif
            <h2 class="combo-packages__div-25">{{ $b['name'] }}</h2>
            @if ($b['desc'])<p class="combo-packages__p-26">{{ $b['desc'] }}</p>@endif
            <div class="combo-packages__div-27">
              @foreach ($b['items'] as $it)<span class="combo-packages__span-28"><span class="combo-packages__span-29">✓</span>{{ $it['name'] }}@if ($it['qty'] > 1) × {{ $it['qty'] }}@endif</span>@endforeach
            </div>
            <div class="combo-packages__div-30">
              <span class="combo-packages__span-31">{{ $b['priceStr'] }}</span>
              @if ($b['save'] > 0)<span class="combo-packages__span-32">{{ $b['sumStr'] }}</span><span class="combo-packages__span-33">{{ __('aurelle.combo_packages.you_save_savestr', ['saveStr' => $b['saveStr']]) }}</span>@endif
            </div>
            @if ($b['ok'] && $b['add'])
              <button class="combo-packages__button-34" type="button" data-combo="{{ $b['add'] }}"><svg class="combo-packages__svg-35" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>{{ __('aurelle.combo_packages.add_combo_to_bag') }}</button>
            @else
              <span class="combo-packages__button-34" style="opacity:.5">{{ __('aurelle.card.sold_out') }}</span>
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>
</main>
@endsection
