{{-- The houses we carry: brands with a logo (Products → Brands). Hovering a logo shows that
     brand in the feature panel (its picture, origin and description; js/sliders.js). --}}
@php
    $brands = $home->brands();
    $rows = $brands->count() ? collect([0, 3, 5])->map(fn ($o) => $brands->slice($o % $brands->count())->concat($brands->take($o % $brands->count()))->values()) : collect();
    $rowCls = [[23, 24, 25, 26, 'data-bmq'], [27, 28, 29, 30, 'data-bmq-r'], [31, 32, 33, 34, 'data-bmq2']];
@endphp
@if ($brands->isNotEmpty())
<section class="home-brands-section" data-reveal="1" data-screen-label="Home · Brands" data-brands>
  <div class="home-brands__div-2">
    <div class="home-brands__div-3" data-glow="1"></div>
    <div class="home-brands__div-4">
      <div class="home-brands__div-5">
        <div class="home-brands__div-6"><span class="home-brands__span-7"></span>{{ __('aurelle.home_brands.the_houses_we_carry') }}</div>
        <h2 class="home-brands__h-8">{{ __('aurelle.home_brands.brandcount_independent', ['brandCount' => $brands->count()]) }} <em class="home-brands__em-9">{{ __('aurelle.home_brands.beauty_houses') }}</em></h2>
      </div>
      <div class="home-brands__div-10">
        @foreach ($brands as $k => $brand)
          <div class="home-brands__div-11" data-brand-bg="{{ $k }}" style="opacity:{{ $k === 0 ? 1 : 0 }};transform:scale({{ $k === 0 ? '1' : '1.08' }})"><div class="home-brands__div-12" data-kenburns="1" style="background-image:{{ \App\Support\Themes\Aurelle::bg($brand->image) }}"></div></div>
        @endforeach
        <div class="home-brands__div-13"></div>
        @foreach ($brands as $k => $brand)
          <div class="home-brands__div-14" data-brand-pane="{{ $k }}" @if ($k) hidden @endif>
            <div class="home-brands__div-15"><span class="home-brands__span-16">{{ str_pad((string) ($k + 1), 2, '0', STR_PAD_LEFT) }}</span><span class="home-brands__span-17"></span>{{ $brand->origin }}</div>
            <div class="home-brands__div-18">{{ $brand->name }}</div>
            <div class="home-brands__div-19">{{ \Illuminate\Support\Str::limit(\App\Support\RichText::text((string) $brand->description), 90) }}</div>
            <a class="home-brands__button-20" data-btn href="{{ store_route('brands.show', ['slug' => $brand->slug]) }}">{{ __('aurelle.home_brands.shop_name', ['name' => $brand->name]) }}<svg class="home-brands__svg-21" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
          </div>
        @endforeach
      </div>
    </div>
    <div class="home-brands__div-22">
      @foreach ($rows as $r => $row)
        @php [$outer, $inner, $btn, $logo, $anim] = $rowCls[$r]; @endphp
        <div class="home-brands__div-{{ $outer }}"><div class="home-brands__div-{{ $inner }}" {{ $anim }}="1">
          @foreach ($row->concat($row) as $n => $brand)
            @php $k = $brands->search(fn ($x) => $x->id === $brand->id); $on = $k === 0; @endphp
            <a class="home-brands__button-{{ $btn }}" data-btn data-brand="{{ $k }}" href="{{ store_route('brands.show', ['slug' => $brand->slug]) }}" aria-label="{{ $brand->name }}" @if ($n >= $row->count()) tabindex="-1" aria-hidden="true" @endif
               style="border:1px solid {{ $on ? '#D98C9A' : 'rgba(205,215,230,.9)' }};background:{{ $on ? '#FFFFFF' : 'rgba(255,255,255,.55)' }};box-shadow:{{ $on ? '0 20px 40px -24px rgba(181,96,111,.6)' : 'none' }}">
              <span class="home-brands__span-{{ $logo }}" style="background-image:url({{ $brand->logoUrl() }});filter:{{ $on ? 'none' : 'grayscale(1)' }};opacity:{{ $on ? 1 : .7 }}"></span>
            </a>
          @endforeach
        </div></div>
      @endforeach
    </div>
  </div>
</section>
@endif
