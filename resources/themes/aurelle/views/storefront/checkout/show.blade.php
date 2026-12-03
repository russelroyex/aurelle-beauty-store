{{--
    Checkout — the design's one-page checkout (four numbered parts) with the approved mockup
    "Checkout: delivery & payment": rates from Settings → Shipping (flat rates by country, plus
    Aramex and UPS live rates when they are on), payment methods from Settings → Payments (card
    via Stripe's secure page, PayPal, Tabby, cash on delivery), Glow points, and the State list for
    every country. Totals for each delivery × payment pair come from the server (totalsMatrix), so
    the summary changes at once. Behaviour: js/checkout.js.
--}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.checkout.checkout'))
@section('body_class', 'page-checkout')
@section('bare', true)
@section('noindex', true)

@section('content')
@php
    use App\Support\Countries;
    use App\Support\States;
    $field = fn (string $key) => old($key, $defaults[$key] ?? '');
    [$first, $last] = array_pad(explode(' ', trim((string) $field('name')), 2), 2, '');
    $country = $defaults['country'];
    $states = $country === 'AE' ? [] : States::of($country);
    $rateCode = old('shipping_method', array_key_first($rates));
    $gatewayCode = old('payment_method', array_key_first($gateways));
    $current = $totalsMatrix[$rateCode][$gatewayCode] ?? null;
    $lines = \App\Support\Themes\AurelleBag::lines($summary);
    $currency = app(\App\Services\Currency\CurrencyService::class)->current();
    $rewards = app(\App\Services\Rewards\RewardsService::class);
    $user = auth('web')->user();
    $balance = $user && $rewards->enabled() ? $rewards->balance($user) : 0;
    $items = $summary->subtotal->subtract($summary->promotionAmount ?? \App\Support\Money::zero($summary->subtotal->currency))->subtract($summary->discountAmount ?? \App\Support\Money::zero($summary->subtotal->currency));
    [$canUse, $canValue] = $balance ? $rewards->redeemable($user, $items, $balance) : [0, null];
    $marks = ['stripe' => ['CARD', '#222634', '#fff'], 'paypal' => ['PayPal', '#EEF3FF', '#003087'], 'tabby' => ['tabby', '#3BFFC1', '#292929'], 'cod' => ['COD', '#FBF1F2', '#B5606F']];
    // Tabby's four payments for each delivery choice (a quarter of that total, rounded up).
    $quarters = isset($gateways['tabby']) ? collect($rates)->map(function ($rate) use ($summary, $ratePrice, $gateways) {
        $t = app(\App\Services\Orders\TotalsCalculator::class)->calculate($summary->subtotal, $ratePrice($rate), \App\Support\Money::of($gateways['tabby']->fee(), $summary->subtotal->currency), $summary->totalDiscount());

        return price(\App\Support\Money::ofMinor(intdiv($t->grandTotal->minor + 3, 4), $t->grandTotal->currency));
    })->all() : [];
@endphp
<div class="product-detail__div-99">
  <div class="product-detail__div-100">
    <a class="product-detail__button-101" data-btn href="{{ store_route('cart') }}">{{ __('aurelle.checkout.back_to_bag') }}</a>
    <a class="product-detail__div-102" href="{{ store_route('home') }}"><img class="product-detail__img-103" src="{{ \App\Support\Themes\Aurelle::logo() }}" alt="{{ settings()->trans('general.store_name') }}" width="160" height="37"></a>
    <div class="product-detail__div-104"><svg class="product-detail__svg-105" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>{{ __('aurelle.product_detail.secure') }}</div>
  </div>
</div>
<main class="checkout-section" data-screen-label="Checkout" data-checkout data-totals='@json($totalsMatrix)' data-quarters='@json($quarters)'
      data-place="{{ __('aurelle.checkout.place_order_totalstr', ['totalStr' => '%']) }}" data-continue="{{ __('aurelle.checkout.continue_to', ['name' => '#', 'totalStr' => '%']) }}" data-points-url="{{ Route::has('cart.points') ? store_route('cart.points') : '' }}">
  <form class="checkout__form-2" method="POST" action="{{ store_route('checkout.store') }}" data-checkout-form>
    @csrf
    <div>
      <h1 class="checkout__h-3">{{ __('aurelle.checkout.checkout') }}</h1>
      <label class="checkout__label-4">{{ __('aurelle.checkout.shipping_to') }}
        <select class="checkout__select-5" name="country" data-country autocomplete="country">
          @foreach (Countries::allowed() as $code => $name)<option value="{{ $code }}" @selected($code === $country)>{{ $name }}</option>@endforeach
        </select>
      </label>
      <div class="checkout__div-6">{{ __('aurelle.checkout.prices_shown_in_currencyname', ['currencyName' => $currency->name.' ('.$currency->code.')']) }}</div>
    </div>

    @if ($errors->any())<div class="au-alert" role="alert">{{ $errors->first() }}</div>@endif

    <fieldset class="checkout__fieldset-7">
      <legend class="checkout__legend-8">{{ __('aurelle.checkout.1_contact') }}</legend>
      <div class="checkout__div-9">
        <input class="checkout__input-10" name="email" required type="email" maxlength="255" value="{{ $field('email') }}" placeholder="{{ __('aurelle.checkout.email_address') }}" aria-label="{{ __('aurelle.checkout.email_address') }}" autocomplete="email" dir="ltr">
        <input class="checkout__input-11" name="phone" type="tel" @if (settings()->bool('checkout.require_phone', true)) required @endif value="{{ $field('phone') }}" placeholder="{{ __('aurelle.checkout.phone') }}" aria-label="{{ __('aurelle.checkout.phone') }}" autocomplete="tel" dir="ltr">
      </div>
      @guest('web')<p class="au-mini" style="margin-top:8px">{{ \App\Support\Themes\Aurelle::withHtml('aurelle.checkout.have_account', ['link' => '<a href="'.e(store_route('login')).'?redirect=checkout">'.e(__('aurelle.checkout.sign_in')).'</a>']) }}</p>@endguest
    </fieldset>

    <fieldset class="checkout__fieldset-12">
      <legend class="checkout__legend-13">{{ __('aurelle.checkout.2_shipping_address') }}</legend>
      @if ($savedAddresses->count() > 1)
        <select class="checkout__input-17" data-saved-address aria-label="{{ __('aurelle.checkout.saved_address') }}">
          <option value="">{{ __('aurelle.checkout.saved_address') }}</option>
          @foreach ($savedAddresses as $a)<option value="{{ json_encode(['name' => $a->name, 'phone' => $a->phone, 'country' => $a->country, 'region' => $a->region, 'emirate' => $a->emirate, 'city' => $a->city, 'address_line' => $a->address_line, 'building' => $a->building, 'postcode' => $a->postcode]) }}">{{ $a->name }} · {{ $a->address_line }}, {{ $a->city }}</option>@endforeach
        </select>
      @endif
      <div class="checkout__div-14">
        <input class="checkout__input-15" name="first_name" required maxlength="60" value="{{ old('first_name', $first) }}" placeholder="{{ __('aurelle.checkout.first_name') }}" aria-label="{{ __('aurelle.checkout.first_name') }}" autocomplete="given-name">
        <input class="checkout__input-16" name="last_name" maxlength="60" value="{{ old('last_name', $last) }}" placeholder="{{ __('aurelle.checkout.last_name') }}" aria-label="{{ __('aurelle.checkout.last_name') }}" autocomplete="family-name">
      </div>
      <input class="checkout__input-17" name="address_line" required maxlength="200" value="{{ $field('address_line') }}" placeholder="{{ __('aurelle.checkout.address') }}" aria-label="{{ __('aurelle.checkout.address') }}" autocomplete="address-line1">
      <input class="checkout__input-17" name="building" maxlength="100" value="{{ $field('building') }}" placeholder="{{ __('aurelle.checkout.building') }}" aria-label="{{ __('aurelle.checkout.building') }}" autocomplete="address-line2">
      <div class="checkout__div-18">
        @if ($country === 'AE')
          <select class="checkout__input-19" name="emirate" required aria-label="{{ __('aurelle.checkout.state') }}" autocomplete="address-level1">
            @foreach (config('store.emirates') as $e)<option value="{{ $e }}" @selected($field('emirate') === $e)>{{ __('store.emirates.'.$e) }}</option>@endforeach
          </select>
        @elseif ($states !== [])
          <select class="checkout__input-19" name="region" required aria-label="{{ __('aurelle.checkout.state') }}" autocomplete="address-level1">
            <option value="">{{ __('aurelle.checkout.state') }}</option>
            @foreach ($states as $s)<option value="{{ $s }}" @selected($field('region') === $s)>{{ $s }}</option>@endforeach
          </select>
        @else
          <input class="checkout__input-19" name="region" maxlength="100" value="{{ $field('region') }}" placeholder="{{ __('aurelle.checkout.state') }}" aria-label="{{ __('aurelle.checkout.state') }}" autocomplete="address-level1">
        @endif
        <input class="checkout__input-20" name="city" required maxlength="100" value="{{ $field('city') }}" placeholder="{{ __('aurelle.checkout.city') }}" aria-label="{{ __('aurelle.checkout.city') }}" autocomplete="address-level2">
        <input class="checkout__input-21" name="postcode" maxlength="20" value="{{ $field('postcode') }}" placeholder="{{ __('aurelle.checkout.postcode') }}" aria-label="{{ __('aurelle.checkout.postcode') }}" autocomplete="postal-code" dir="ltr">
      </div>
      @auth('web')<label class="au-check" style="margin-top:10px"><input type="checkbox" name="save_address" value="1" @checked(old('save_address', true))> {{ __('aurelle.checkout.save_address') }}</label>@endauth
    </fieldset>

    <fieldset class="checkout__fieldset-22">
      <legend class="checkout__legend-23">{{ __('aurelle.checkout.3_delivery') }}</legend>
      <input type="hidden" name="shipping_method" value="{{ $rateCode }}" data-rate-input>
      @forelse ($rates as $code => $rate)
        @php $on = $code === $rateCode; $price = $ratePrice($rate); @endphp
        <button class="checkout__button-24" type="button" role="radio" aria-checked="{{ $on ? 'true' : 'false' }}" data-rate="{{ $code }}" style="border:1.5px solid {{ $on ? '#222634' : '#E1E8F2' }};background:{{ $on ? '#EEF2F8' : '#F7F9FC' }}">
          <span class="checkout__span-25"><span class="checkout__span-26" style="background:{{ $on ? '#222634' : 'transparent' }}"></span></span>
          <span class="checkout__span-27"><span class="checkout__span-28">{{ $rate->label() }}</span>@if ($rate->note())<span class="checkout__span-29">{{ $rate->note() }}</span>@endif</span>
          <span class="checkout__span-30">{{ $price->isZero() ? __('aurelle.checkout.free') : price($price) }}</span>
        </button>
      @empty
        <p class="au-alert">{{ __('aurelle.checkout.no_delivery') }}</p>
      @endforelse
    </fieldset>

    <fieldset class="checkout__fieldset-31">
      <legend class="checkout__legend-32">{{ __('aurelle.checkout.4_payment') }}</legend>
      <input type="hidden" name="payment_method" value="{{ $gatewayCode }}" data-pay-input>
      <div class="checkout__div-33">
        @foreach ($gateways as $code => $gateway)
          @php $on = $code === $gatewayCode; $mark = $marks[$code] ?? [mb_strtoupper(mb_substr($gateway->label(), 0, 4)), '#E6EEF8', '#222634']; @endphp
          <button class="checkout__button-34" type="button" role="radio" aria-checked="{{ $on ? 'true' : 'false' }}" data-pay="{{ $code }}" data-pay-name="{{ $gateway->label() }}" style="border:1.5px solid {{ $on ? '#222634' : '#E1E8F2' }};background:{{ $on ? '#EEF2F8' : '#F7F9FC' }}">
            <span class="checkout__span-35" style="background:{{ $mark[1] }};color:{{ $mark[2] }}">{{ $mark[0] }}</span>
            <span><span class="checkout__span-36">{{ $gateway->label() }}</span>
              <span class="checkout__span-37" @if ($code === 'tabby') data-tabby-note="{{ __('aurelle.checkout.tabby_note', ['amount' => '%']) }}" @endif>
                @if ($code === 'tabby'){{ __('aurelle.checkout.tabby_note', ['amount' => $quarters[$rateCode] ?? '']) }}
                @elseif ($code === 'stripe'){{ $gateway->description() ?: __('aurelle.checkout.card_note') }}
                @elseif ($code === 'cod'){{ (float) $gateway->fee() > 0 ? __('aurelle.checkout.cod_note', ['fee' => price($gateway->fee())]) : ($gateway->description() ?: __('aurelle.checkout.cod_free')) }}
                @else{{ $gateway->description() ?: __('aurelle.checkout.paypal_note') }}@endif
              </span></span>
          </button>
        @endforeach
      </div>
      <div class="checkout__div-42" data-pay-info="stripe" @unless ($gatewayCode === 'stripe') hidden @endunless>{{ __('aurelle.checkout.card_redirect') }}</div>
      <div class="checkout__div-42" data-pay-info="paypal" @unless ($gatewayCode === 'paypal') hidden @endunless>{{ __('aurelle.checkout.you_ll_be_redirected', ['payName' => 'PayPal']) }}</div>
      <div class="checkout__div-42" data-pay-info="tabby" @unless ($gatewayCode === 'tabby') hidden @endunless>{{ __('aurelle.checkout.you_ll_be_redirected', ['payName' => 'tabby']) }}</div>
      <div class="checkout__div-43" data-pay-info="cod" @unless ($gatewayCode === 'cod') hidden @endunless>{{ __('aurelle.checkout.pay_in_cash_when') }}</div>
      @if ($gateways === [])<p class="au-alert">{{ __('aurelle.checkout.no_payment') }}</p>@endif
    </fieldset>

    @if (settings()->bool('checkout.order_notes', true))
      <input class="checkout__input-17" name="notes" maxlength="500" value="{{ old('notes') }}" placeholder="{{ __('aurelle.checkout.notes') }}" aria-label="{{ __('aurelle.checkout.notes') }}">
    @endif
    <label class="au-check"><input type="checkbox" name="marketing_opt_in" value="1" @checked(old('marketing_opt_in'))> {{ __('aurelle.checkout.marketing') }}</label>
    <button class="checkout__button-44" type="submit" data-place-button @disabled($rates === [] || $gateways === [])>{{ __('aurelle.checkout.place_order_totalstr', ['totalStr' => $current['total'] ?? price($summary->discountedSubtotal())]) }}</button>
    <div class="checkout__div-45">{{ \App\Support\Themes\Aurelle::withHtml('aurelle.checkout.by_placing_your_order', ['terms' => '<a href="'.e(store_route('pages.show', ['slug' => 'terms-and-conditions'])).'">'.e(__('aurelle.checkout.terms')).'</a>', 'privacy' => '<a href="'.e(store_route('pages.show', ['slug' => 'privacy-policy'])).'">'.e(__('aurelle.checkout.privacy')).'</a>']) }}</div>
  </form>

  <aside class="sidebar__aside-206">
    <div class="sidebar__div-207">{{ trans_choice('aurelle.sidebar.order_summary_cartcount', $summary->count, ['cartCount' => $summary->count]) }}</div>
    <div class="sidebar__div-208">
      @foreach ($lines as $c)
        <div class="sidebar__div-209">
          <div class="sidebar__div-210" style="background-image:{{ $c['bg'] }}"><span class="sidebar__span-211">{{ $c['qty'] }}</span></div>
          <div class="sidebar__div-212"><div class="sidebar__div-213">{{ $c['brand'] }}</div><div class="sidebar__div-214">{{ $c['name'] }}@if ($c['size']) · {{ $c['size'] }}@endif</div></div>
          <div class="sidebar__div-215">{{ $c['lineStr'] }}</div>
        </div>
      @endforeach
    </div>
    @if ($summary->discount)
      <form class="sidebar__div-216" method="POST" action="{{ store_route('cart.discount.remove') }}">
        @csrf @method('DELETE')
        <input class="sidebar__input-217" value="{{ $summary->discount->code }}" readonly aria-label="{{ __('aurelle.sidebar.gift_card_or_code') }}">
        <button class="sidebar__button-218" type="submit">{{ __('aurelle.sidebar.remove') }}</button>
      </form>
    @else
      <form class="sidebar__div-216" method="POST" action="{{ store_route('cart.discount') }}">
        @csrf
        <input class="sidebar__input-217" name="code" required maxlength="40" placeholder="{{ __('aurelle.sidebar.gift_card_or_code') }}" aria-label="{{ __('aurelle.sidebar.gift_card_or_code') }}">
        <button class="sidebar__button-218" type="submit">{{ __('aurelle.sidebar.apply') }}</button>
      </form>
    @endif
    @error('code')<div class="sidebar__div-219" style="color:#B5606F">{{ $message }}</div>@enderror

    @if ($canUse > 0 || $summary->pointsUsed > 0)
      <label class="au-check au-points">
        <span class="au-ico" aria-hidden="true" style="width:36px;height:36px;border-radius:11px"><x-store.icon name="star" :size="18" :stroke="1.6" /></span>
        <span style="flex:1"><b style="color:#222634">{{ __('aurelle.checkout.use_points', ['points' => number_format($summary->pointsUsed ?: $canUse), 'name' => $rewards->name()]) }}</b>
          <span class="au-mini" style="display:block">{{ __('aurelle.checkout.points_have', ['balance' => number_format($balance), 'value' => price($summary->pointsAmount ?? $canValue)]) }}</span></span>
        <input type="checkbox" class="au-switch" data-points="{{ $canUse }}" @checked($summary->pointsUsed > 0) aria-label="{{ __('aurelle.checkout.use_points', ['points' => number_format($canUse), 'name' => $rewards->name()]) }}">
      </label>
    @endif

    <div class="sidebar__div-220">
      <div class="sidebar__div-221"><span>{{ __('aurelle.sidebar.subtotal') }}</span><span>{{ price($summary->subtotal) }}</span></div>
      @foreach ($summary->promotions as $deal)<div class="sidebar__div-222"><span>{{ $deal['name'][app()->getLocale()] ?? $deal['name']['en'] }}</span><span>−{{ price($deal['amount']) }}</span></div>@endforeach
      @if ($summary->discountAmount)<div class="sidebar__div-222"><span>{{ $summary->discount->code }}</span><span>−{{ price($summary->discountAmount) }}</span></div>@endif
      @if ($summary->pointsAmount)<div class="sidebar__div-222"><span>{{ $rewards->name() }}</span><span>−{{ price($summary->pointsAmount) }}</span></div>@endif
      <div class="sidebar__div-223"><span>{{ __('aurelle.sidebar.shipping') }}</span><span data-sum="shipping">{{ $current['shipping'] ?? '—' }}</span></div>
      <div class="sidebar__div-223" data-fee-row @unless ($current['fee'] ?? null) hidden @endunless><span>{{ __('aurelle.checkout.cod_fee') }}</span><span data-sum="fee">{{ $current['fee'] ?? '' }}</span></div>
      <div class="sidebar__div-224"><span>{{ __('aurelle.sidebar.total') }}</span><span data-sum="total">{{ $current['total'] ?? price($summary->discountedSubtotal()) }}</span></div>
      @if (settings()->bool('tax.enabled'))
        <div class="sidebar__div-225">{{ settings()->bool('tax.prices_include_tax', true) ? __('aurelle.checkout.tax_included', ['label' => settings()->trans('tax.label') ?: 'VAT']) : __('aurelle.checkout.tax_added', ['label' => settings()->trans('tax.label') ?: 'VAT']) }} <span data-sum="tax">{{ $current['tax'] ?? '' }}</span></div>
      @endif
    </div>
  </aside>
</main>
@endsection
