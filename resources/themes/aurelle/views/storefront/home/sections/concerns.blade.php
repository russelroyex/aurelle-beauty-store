{{-- Shop by concern (Products → Concerns): a tab per concern; the panel shows its picture,
     description, key ingredients and two of its products. The tabs advance every 5 seconds
     until the visitor picks one (js/sliders.js). Panes use display:contents so the design's
     grid stays as it is. --}}
@php $concerns = $home->concerns(); @endphp
@if ($concerns !== [])
<section class="home-shop-by-concern-section" data-reveal="1" data-screen-label="Home · Shop by Concern" data-concerns>
  <div class="home-shop-by-concern__div-2">
    <div class="home-shop-by-concern__div-3" data-glow="1"></div>
    <div class="home-shop-by-concern__div-4" data-glow="1"></div>
    <div class="home-shop-by-concern__div-5">
      <div class="home-shop-by-concern__div-6"><div class="home-shop-by-concern__div-7"><span class="home-shop-by-concern__span-8"></span>{{ __('aurelle.home_shop_by_concern.shop_by_concern') }}</div><h2 class="home-shop-by-concern__h-9">{{ __('aurelle.home_shop_by_concern.what_does_your_skin') }} <em class="home-shop-by-concern__em-10">{{ __('aurelle.home_shop_by_concern.need_today') }}</em></h2></div>
      <p class="home-shop-by-concern__p-11">{{ __('aurelle.home_shop_by_concern.pick_a_concern_we') }}</p>
    </div>
    <div class="home-shop-by-concern__div-12" role="tablist">
      @foreach ($concerns as $i => $p)
        @php $on = $i === 0; @endphp
        <button class="home-shop-by-concern__button-13" type="button" role="tab" data-concern="{{ $i }}" aria-selected="{{ $on ? 'true' : 'false' }}" style="border:1px solid {{ $on ? '#222634' : 'rgba(205,215,230,.9)' }};background:{{ $on ? '#222634' : 'rgba(255,255,255,.75)' }};color:{{ $on ? '#FFFFFF' : '#222634' }};box-shadow:{{ $on ? '0 16px 30px -18px rgba(34,38,52,.7)' : 'none' }}">
          <span class="home-shop-by-concern__span-14" style="background:{{ $on ? '#F2B8C3' : '#FFFFFF' }};color:{{ $on ? '#222634' : '#B5606F' }}"><x-store.icon :name="$p['icon']" :size="19" :stroke="1.6" /></span>{{ $p['n'] }}<span class="home-shop-by-concern__span-15" style="width:0%;transition:none"></span>
        </button>
      @endforeach
    </div>
    <div class="home-shop-by-concern__div-16">
      <div class="home-shop-by-concern__div-17">
        @foreach ($concerns as $i => $p)<div class="home-shop-by-concern__div-18" data-concern-bg="{{ $i }}" style="opacity:{{ $i === 0 ? 1 : 0 }};transform:scale({{ $i === 0 ? '1' : '1.15' }})"><div class="home-shop-by-concern__div-19" data-kenburns="1" style="background-image:{{ $p['bg'] }}"></div></div>@endforeach
        <div class="home-shop-by-concern__div-20"></div>
        <div class="home-shop-by-concern__div-21" data-spin="1"></div>
        @foreach ($concerns as $i => $p)
          <div class="au-contents" data-concern-pane="{{ $i }}" @if ($i) hidden @endif>
            <span class="home-shop-by-concern__span-22"><x-store.icon :name="$p['icon']" :size="19" :stroke="1.6" /></span>
            <div class="home-shop-by-concern__div-23">{{ __('aurelle.home_shop_by_concern.concernno_06_concern', ['concernNo' => $p['no'], 'total' => str_pad((string) count($concerns), 2, '0', STR_PAD_LEFT)]) }}</div>
            <h3 class="home-shop-by-concern__h-24">{{ $p['n'] }}</h3>
            @if ($p['d'])<p class="home-shop-by-concern__p-25">{{ $p['d'] }}</p>@endif
            @if ($p['ingredients'] !== [])
              <div class="home-shop-by-concern__div-26">
                <div class="home-shop-by-concern__div-27">{{ __('aurelle.home_shop_by_concern.key_ingredients') }}</div>
                <div class="home-shop-by-concern__div-28">
                  @foreach ($p['ingredients'] as $ci)<span class="home-shop-by-concern__span-29">{{ $ci }}</span>@endforeach
                </div>
              </div>
            @endif
            <a class="home-shop-by-concern__button-30" data-btn href="{{ $p['url'] }}">{{ __('aurelle.home_shop_by_concern.shop_all') }}<span class="home-shop-by-concern__span-31"><svg class="home-shop-by-concern__svg-32" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></a>
          </div>
        @endforeach
      </div>
      @foreach ($concerns as $i => $p)
        <div class="au-contents" data-concern-pane="{{ $i }}" @if ($i) hidden @endif>
          @foreach ($p['products'] as $item)
            <div class="home-shop-by-concern__div-33"><x-store.product-card :p="$item" /></div>
          @endforeach
        </div>
      @endforeach
    </div>
  </div>
</section>
@endif
