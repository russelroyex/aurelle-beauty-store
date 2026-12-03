{{-- The luxe collection: promo banner 6 (Content → Banners: eyebrow, title "headline | words in
     italics", text, button, link, picture), two more pictures (Online Store → Theme content →
     Pictures) and three highlights (Content → Menus → "home-luxe": "Title | detail" per item). --}}
@php
    $b = $home->promo(6);
    $pic2 = \App\Support\Themes\AurelleOptions::picture('luxe_image_2_id', 'medium');
    $pic3 = \App\Support\Themes\AurelleOptions::picture('luxe_image_3_id', 'medium');
    [$h, $em] = $b?->title ? \App\Support\Themes\Aurelle::pair($b->title) : [__('aurelle.home_promo.a_little_luxury'), __('aurelle.home_promo.every_day')];
    $rows = app(\App\Services\Navigation\MenuRepository::class)->get('home-luxe')?->tree?->map(fn ($i) => \App\Support\Themes\Aurelle::pair((string) $i->label))->take(3)->values()->all() ?? []
        ?: [[__('aurelle.home_promo.heirloom_fragrances'), __('aurelle.home_promo.long_lasting_eau_de')], [__('aurelle.home_promo.silk_finish_creams'), __('aurelle.home_promo.rich_textures_light_on')], [__('aurelle.home_promo.sculpting_tools'), __('aurelle.home_promo.rose_quartz').' & '.__('aurelle.home_promo.jade_rituals')]];
    $icons = ['<path d="M9 3h6v3H9z"></path><path d="M7 6h10a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z"></path><path d="M12 11v5"></path>', '<path d="M5 11h14v6a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4z"></path><path d="M7 11V8a5 5 0 0 1 10 0v3"></path>', '<path d="M12 3l1.9 4.6L19 8.2l-3.8 3.3 1.1 5L12 14l-4.3 2.5 1.1-5L5 8.2l5.1-.6Z"></path>'];
    $nums = [[22, 23, 24, 25, 26], [27, 28, 29, 30, 31], [32, 33, 34, 35, 36]];
@endphp
<section class="home-promo-section" data-reveal="1" data-screen-label="Home · Promo">
  <div class="home-promo__div-2">
    <div class="home-promo__div-3">
      <div class="home-promo__div-4"><div class="home-promo__div-5" data-parallax="0.06" @if ($b?->image) style="background-image:{{ \App\Support\Themes\Aurelle::bg($b->image) }}" @endif></div></div>
      <div class="home-promo__div-6"><div class="home-promo__div-7" data-parallax="-0.08" @if ($pic2) style="background-image:{{ $pic2 }}" @endif></div></div>
      <div class="home-promo__div-8"><div class="home-promo__div-9" data-parallax="0.1" @if ($pic3) style="background-image:{{ $pic3 }}" @endif></div></div>
      <div class="home-promo__div-10" data-float="1"><span class="home-promo__span-11">✦</span><span class="home-promo__span-12"><span class="home-promo__span-13">{{ __('aurelle.home_promo.gift_wrapped') }}</span><span class="home-promo__span-14">{{ __('aurelle.home_promo.on_every_luxe_order') }}</span></span></div>
    </div>
    <div class="home-promo__div-15">
      <div class="home-promo__div-16"><span class="home-promo__span-17"></span>{{ $b?->eyebrow ?: __('aurelle.home_promo.the_luxe_collection') }}</div>
      <h2 class="home-promo__h-18">{{ $h }} @if ($em)<em class="home-promo__em-19">{{ $em }}</em>@endif</h2>
      <p class="home-promo__p-20">{{ $b?->text ?: __('aurelle.home_promo.heirloom_fragrances_silk_finish') }}</p>
      <div class="home-promo__div-21">
        @foreach ($rows as $k => [$t, $d])
          @php [$row, $ic, $svg, $tt, $dd] = $nums[$k]; @endphp
          <div class="home-promo__div-{{ $row }}"><span class="home-promo__span-{{ $ic }}"><svg class="home-promo__svg-{{ $svg }}" viewBox="0 0 24 24">{!! $icons[$k] !!}</svg></span><span class="home-promo__span-{{ $tt }}">{{ $t }}</span><span class="home-promo__span-{{ $dd }}">{{ $d }}</span></div>
        @endforeach
      </div>
      <div class="home-promo__div-37"><a class="home-promo__button-38" data-btn href="{{ $b?->href() ?: store_route('shop') }}">{{ $b?->button_label ?: __('aurelle.home_promo.explore_the_collection') }}<span class="home-promo__span-39"><svg class="home-promo__svg-40" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a></div>
    </div>
  </div>
</section>
