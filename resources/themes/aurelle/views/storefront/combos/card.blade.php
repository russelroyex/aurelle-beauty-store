{{-- One combo card (homepage rail), from App\Support\Themes\AurelleHome::comboCard(). --}}
<div class="home-combo-packages__div-19">
  <div class="home-combo-packages__div-20">
    <div class="home-combo-packages__div-21" style="background-image:{{ $b['img0'] }}"></div>
    <div class="home-combo-packages__div-22"></div>
    @if ($b['save'] > 0)<div class="home-combo-packages__div-23"><div><div class="home-combo-packages__div-24">{{ __('aurelle.home_combo_packages.save') }}</div><div class="home-combo-packages__div-25">{{ $b['savePct'] }}</div></div></div>@endif
    <div class="home-combo-packages__div-26">
      <span class="home-combo-packages__span-27" style="background-image:{{ $b['img1'] }}"></span>
      <span class="home-combo-packages__span-28" style="background-image:{{ $b['img2'] }}"></span>
      <span class="home-combo-packages__span-29">{{ trans_choice('aurelle.home_combo_packages.count_items', $b['count'], ['count' => $b['count']]) }}</span>
    </div>
  </div>
  <div class="home-combo-packages__div-30">
    @if ($b['tag'])<div class="home-combo-packages__div-31">{{ $b['tag'] }}</div>@endif
    <div class="home-combo-packages__div-32">{{ $b['name'] }}</div>
    @if ($b['desc'])<div class="home-combo-packages__div-33">{{ $b['desc'] }}</div>@endif
    <div class="home-combo-packages__div-34">
      <div class="home-combo-packages__div-35">
        <span class="home-combo-packages__span-36"><span class="home-combo-packages__span-37">{{ $b['priceStr'] }}</span>@if ($b['save'] > 0)<span class="home-combo-packages__span-38">{{ $b['sumStr'] }}</span>@endif</span>
        @if ($b['save'] > 0)<span class="home-combo-packages__span-39">{{ __('aurelle.home_combo_packages.you_save_savestr', ['saveStr' => $b['saveStr']]) }}</span>@endif
      </div>
      @if ($b['add'])
        <button class="home-combo-packages__button-40" type="button" data-combo="{{ $b['add'] }}" aria-label="{{ __('aurelle.home_combo_packages.add_combo_to_bag') }}"><svg class="home-combo-packages__svg-41" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>{{ __('aurelle.home_combo_packages.add_set') }}</button>
      @endif
    </div>
  </div>
</div>
