{{-- Newsletter: sign-up with the welcome code (Online Store → Theme content → "Newsletter welcome
     code"; "—" hides the code), the picture (Theme content → Pictures), three featured products
     at the code's price and how far the visitor's bag is from free delivery. --}}
@php
    $welcome = $home->welcome();
    $picks = $home->memberPicks($welcome);
    $pic = \App\Support\Themes\AurelleOptions::picture('newsletter_image_id');
    $free = \App\Support\Themes\AurelleBag::freeDelivery(app(\App\Services\Cart\CartService::class)->summary());
    $off = $welcome && $welcome->type === 'percentage' ? rtrim(rtrim((string) $welcome->value, '0'), '.').'%' : null;
@endphp
<section class="home-newsletter-section" data-reveal="1" data-screen-label="Home · Newsletter">
  <div class="home-newsletter__div-2">
    <div class="home-newsletter__div-3">
      <div class="home-newsletter__div-4" data-kenburns="1" @if ($pic) style="background-image:{{ $pic }}" @endif></div>
      <div class="home-newsletter__div-5"></div>
      <div class="home-newsletter__div-6" data-glow="1"></div>
      <div class="home-newsletter__div-7">
        <span class="home-newsletter__span-8"><span class="home-newsletter__span-9"><svg class="home-newsletter__svg-10" viewBox="0 0 24 24"><path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4Z"></path><circle cx="7.5" cy="7.5" r="1.5"></circle></svg></span>{{ __('aurelle.home_newsletter.member_offer') }}</span>
        @if ($welcome)<span class="home-newsletter__span-11">{{ __('aurelle.home_newsletter.code_applies_at_checkout') }}</span>@endif
      </div>
      @if ($off)
        <h2 class="home-newsletter__h-12">{{ __('aurelle.home_newsletter.get') }} <span class="home-newsletter__span-13">{{ __('aurelle.home_newsletter.pct_off', ['pct' => $off]) }}</span><br>{{ __('aurelle.home_newsletter.your_first_order') }}</h2>
      @else
        <h2 class="home-newsletter__h-12">{{ __('aurelle.home_newsletter.join_title') }}</h2>
      @endif
      <p class="home-newsletter__p-14">{{ __('aurelle.home_newsletter.join_aurelle_insiders_for') }}</p>
      <div class="home-newsletter__div-15">
        <form class="home-newsletter__form-16" method="POST" action="{{ store_route('newsletter.subscribe') }}" data-newsletter>
          @csrf
          <span class="home-newsletter__span-17"><svg class="home-newsletter__svg-18" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"></rect><path d="m22 7-10 6L2 7"></path></svg></span>
          <input class="home-newsletter__input-19" type="email" name="email" required maxlength="255" autocomplete="email" placeholder="{{ __('aurelle.home_newsletter.your_email_address') }}" aria-label="{{ __('aurelle.home_newsletter.email_address') }}">
          <button class="home-newsletter__button-20" type="submit">{{ $off ? __('aurelle.home_newsletter.get_pct_off', ['pct' => $off]) : __('aurelle.home_newsletter.subscribe') }}<span class="home-newsletter__span-21"><svg class="home-newsletter__svg-22" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></button>
        </form>
        <div class="home-newsletter__div-23" data-newsletter-done hidden><span class="home-newsletter__span-24"><svg class="home-newsletter__svg-25" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"></path></svg></span>@if ($welcome){{ __('aurelle.home_newsletter.welcome_to_aurelle_your') }} <strong class="home-newsletter__strong-26">{{ $welcome->code }}</strong> {{ __('aurelle.home_newsletter.is_on_its_way') }}@else{{ __('aurelle.home_newsletter.thanks') }}@endif</div>
      </div>
      <div class="home-newsletter__div-27">
        <span class="home-newsletter__span-28"><span class="home-newsletter__span-29"><svg class="home-newsletter__svg-30" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg></span>{{ __('aurelle.home_newsletter.85_000_members') }}</span><span class="home-newsletter__span-31"><span class="home-newsletter__span-32"><svg class="home-newsletter__svg-33" viewBox="0 0 24 24"><path d="M12 3l1.9 4.6L19 8.2l-3.8 3.3 1.1 5L12 14l-4.3 2.5 1.1-5L5 8.2l5.1-.6Z"></path></svg></span>{{ __('aurelle.home_newsletter.4_9_store_rating') }}</span><span class="home-newsletter__span-34"><span class="home-newsletter__span-35"><svg class="home-newsletter__svg-36" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></span>{{ __('aurelle.home_newsletter.no_spam_unsubscribe_anytime') }}</span>
      </div>
    </div>

    @if ($picks !== [])
    <div class="home-newsletter__div-37">
      <div class="home-newsletter__div-38" data-glow="1"></div>
      <div class="home-newsletter__div-39">
        <div class="home-newsletter__div-40"><span class="home-newsletter__span-41">{{ $off ? __('aurelle.home_newsletter.member_prices_this_week') : __('aurelle.home_newsletter.favourites') }}</span>@if ($off)<span class="home-newsletter__span-42">{{ __('aurelle.home_newsletter.unlock_with_your_code') }}</span>@endif</div>
        @if ($welcome)<span class="home-newsletter__span-43"><span class="home-newsletter__span-44"><svg class="home-newsletter__svg-45" viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"></path></svg></span>{{ $welcome->code }}</span>@endif
      </div>
      <div class="home-newsletter__div-46">
        @foreach ($picks as $m)
          <div data-reveal="1" data-reveal-delay="{{ $m['delay'] }}">
            <div class="home-newsletter__div-47">
              <a class="home-newsletter__span-48" href="{{ $m['url'] }}"><span class="home-newsletter__span-49" style="background-image:{{ $m['bg'] }}"></span>@if ($off)<span class="home-newsletter__span-50">-{{ $off }}</span>@endif</a>
              <a class="home-newsletter__span-51" href="{{ $m['url'] }}">
                <span class="home-newsletter__span-52">{{ $m['brand'] }}</span>
                <span class="home-newsletter__span-53">{{ $m['name'] }}</span>
                <span class="home-newsletter__span-54"><span class="home-newsletter__span-55">{{ $m['memberStr'] }}</span>@if ($off)<span class="home-newsletter__span-56">{{ $m['priceStr'] }}</span>@endif<span class="home-newsletter__span-57">{{ $m['stars'] }}</span></span>
              </a>
              @if ($m['canBuy'] && ! $m['hasOptions'])
                <button class="home-newsletter__button-58" type="button" data-add="{{ $m['variantId'] }}" aria-label="{{ __('aurelle.home_newsletter.add_to_bag') }}"><svg class="home-newsletter__svg-59" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg></button>
              @else
                <a class="home-newsletter__button-58" data-btn href="{{ $m['url'] }}" aria-label="{{ __('aurelle.card.choose') }}"><svg class="home-newsletter__svg-59" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg></a>
              @endif
            </div>
          </div>
        @endforeach
      </div>
      @if ($free)
        <div class="home-newsletter__div-60">
          <span class="home-newsletter__span-61"><span class="home-newsletter__span-62"><span class="home-newsletter__span-63"><svg class="home-newsletter__svg-64" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"></rect><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"></path></svg></span>{{ __('aurelle.home_newsletter.free_delivery_progress') }}</span><span class="home-newsletter__span-65">{{ $free['msg'] }}</span></span>
          <span class="home-newsletter__span-66"><span class="home-newsletter__span-67" style="width:{{ $free['pct'] }}%"></span></span>
        </div>
      @endif
    </div>
    @endif
  </div>
</section>
