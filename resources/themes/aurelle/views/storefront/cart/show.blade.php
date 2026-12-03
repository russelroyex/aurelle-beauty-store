{{--
    Bag page (/cart) — the approved mockup "Bag page" in the design's look: lines with quantity,
    remove and move to wishlist, the free-delivery bar, gift wrapping with a note, the summary
    with the code form, the points this order earns, Tabby's four payments, and products to
    complete the routine. Works without the theme script (plain forms).
--}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.bag.title'))
@section('body_class', 'page-bag')
@section('noindex', true)

@section('content')
@php
    use App\Support\Themes\AurelleBag as Bag;
    $lines = Bag::lines($summary);
    $free = Bag::freeDelivery($summary);
    $earns = Bag::earns($summary);
    $quarter = Bag::tabbyQuarter($summary);
    $methods = Bag::methods();
    $inBag = collect($summary->lines)->map(fn ($l) => $l->product->id);
    $recs = app(\App\Services\Catalog\StorefrontCatalog::class)->products()->with('brandRecord')->whereKeyNot($inBag)->orderByDesc('rating_count')->limit(4)->get();
    $marks = ['stripe' => ['VISA · MC', '#fff', '#1A1F71'], 'paypal' => ['PayPal', '#fff', '#003087'], 'tabby' => ['tabby', '#3BFFC1', '#292929'], 'cod' => ['COD', '#fff', '#222634']];
@endphp
<main class="au-wrap" data-screen-label="Bag">
  <nav class="au-crumb" aria-label="{{ __('aurelle.common.breadcrumb') }}"><a href="{{ store_route('home') }}">{{ __('aurelle.shop.home') }}</a><span>/</span><b>{{ __('aurelle.bag.title') }}</b></nav>
  <div class="au-bag-head">
    <div>
      <div class="au-eyebrow">{{ __('aurelle.bag.eyebrow') }}</div>
      <h1 class="au-h1">{{ __('aurelle.bag.your') }} <em>{{ __('aurelle.bag.bag') }}</em> <small>({{ trans_choice('aurelle.bag.items', $summary->count, ['count' => $summary->count]) }})</small></h1>
    </div>
    <a class="au-link" href="{{ store_route('shop') }}">← {{ __('aurelle.bag.continue') }}</a>
  </div>

  @foreach ($summary->notices as $notice)<p class="au-alert" style="margin-top:18px" role="status">{{ $notice }}</p>@endforeach

  @if ($summary->isEmpty())
    <div class="au-card au-empty" style="margin:28px 0 90px">
      <div class="au-empty-ico" aria-hidden="true"><x-store.icon name="bag" :size="30" :stroke="1.5" /></div>
      <h2 class="au-h3">{{ __('aurelle.sidebar.your_bag_is_empty') }}</h2>
      <p class="au-p">{{ __('aurelle.bag.empty_text') }}</p>
      <a class="au-btn" href="{{ store_route('shop') }}">{{ __('aurelle.bag.start_shopping') }} →</a>
    </div>
  @else
    <div class="au-bag">
      <div>
        @if ($free)
          <div class="au-ship" role="status">{{ $free['msg'] }}<div class="au-prog"><i style="width:{{ $free['pct'] }}%"></i></div></div>
        @endif
        @foreach ($lines as $c)
          <div class="au-line">
            <a class="au-line-img" href="{{ $c['url'] }}" style="background-image:{{ $c['bg'] }}" aria-label="{{ $c['name'] }}"></a>
            <div>
              <div class="au-line-brand">{{ $c['brand'] }}</div>
              <a class="au-line-name" href="{{ $c['url'] }}">{{ $c['name'] }}</a>
              @if ($c['size'])<div class="au-mini" style="margin-top:4px">{{ $c['size'] }}</div>@endif
              <div class="au-line-acts">
                <form method="POST" action="{{ $c['remove'] }}">@csrf @method('DELETE')<button type="submit">{{ __('aurelle.sidebar.remove') }}</button></form>
                <form method="POST" action="{{ store_route('wishlist.toggle', ['product' => $c['wishProduct']]) }}" data-move-to-wish data-remove="{{ $c['remove'] }}">@csrf<button type="submit">{{ __('aurelle.bag.move_to_wishlist') }}</button></form>
              </div>
            </div>
            <div class="au-line-foot">
              <form class="au-qty" method="POST" action="{{ $c['update'] }}">
                @csrf @method('PATCH')
                <button type="submit" name="quantity" value="{{ $c['qty'] - 1 }}" aria-label="{{ __('aurelle.sidebar.decrease') }}">−</button>
                <span aria-live="polite">{{ $c['qty'] }}</span>
                <button type="submit" name="quantity" value="{{ $c['qty'] + 1 }}" aria-label="{{ __('aurelle.sidebar.increase') }}" @disabled($c['max'] !== null && $c['qty'] >= $c['max'])>+</button>
              </form>
              <div class="au-line-price">{{ $c['lineStr'] }}@if ($c['origStr'])<s>{{ $c['origStr'] }}</s>@endif</div>
            </div>
          </div>
        @endforeach

        @if (Route::has('cart.gift'))
          <form class="au-gift" method="POST" action="{{ store_route('cart.gift') }}">
            @csrf
            <span class="au-ico" aria-hidden="true"><x-store.icon name="foot_bag" :size="20" :stroke="1.6" /></span>
            <div style="flex:1">
              <label class="au-check"><input type="checkbox" name="gift_wrap" value="1" @checked($summary->giftWrap) data-submit-on-change> <span><b class="au-h3" style="font-size:15px">{{ __('aurelle.bag.gift_title') }}</b><span class="au-mini" style="display:block;margin-top:3px">{{ __('aurelle.bag.gift_text') }}</span></span></label>
              <textarea class="au-input" name="gift_note" maxlength="300" rows="2" placeholder="{{ __('aurelle.bag.gift_note') }}" aria-label="{{ __('aurelle.bag.gift_note') }}">{{ $summary->giftNote }}</textarea>
              <button class="au-chip" type="submit" style="margin-top:10px">{{ __('aurelle.bag.save_note') }}</button>
            </div>
          </form>
        @endif
      </div>

      <aside class="au-bag-side">
        <div class="au-soft">
          <h2 class="au-h3" style="font-size:22px">{{ __('aurelle.bag.summary') }}</h2>
          @if ($summary->discount)
            <form method="POST" action="{{ store_route('cart.discount.remove') }}" style="margin-top:18px">
              @csrf @method('DELETE')
              <button class="au-chip rose" type="submit" aria-label="{{ __('aurelle.bag.remove_code', ['code' => $summary->discount->code]) }}">{{ $summary->discount->code }}@if ($summary->discountAmount) · −{{ price($summary->discountAmount) }}@endif ✕</button>
            </form>
          @else
            <form method="POST" action="{{ store_route('cart.discount') }}" style="display:flex;gap:10px;margin-top:18px">
              @csrf
              <input class="au-input" name="code" required maxlength="40" placeholder="{{ __('aurelle.bag.code_placeholder') }}" aria-label="{{ __('aurelle.bag.code_placeholder') }}" value="{{ old('code') }}">
              <button class="au-btn ghost" type="submit">{{ __('aurelle.sidebar.apply') }}</button>
            </form>
            @error('code')<p class="au-error">{{ $message }}</p>@enderror
          @endif
          <div style="margin-top:16px">
            <div class="au-row">{{ __('aurelle.sidebar.subtotal') }}<b>{{ price($summary->subtotal) }}</b></div>
            @foreach ($summary->promotions as $deal)<div class="au-row rose">{{ $deal['name'][app()->getLocale()] ?? $deal['name']['en'] }}<b>−{{ price($deal['amount']) }}</b></div>@endforeach
            @if ($summary->discountAmount)<div class="au-row rose">{{ __('aurelle.bag.discount', ['code' => $summary->discount->code]) }}<b>−{{ price($summary->discountAmount) }}</b></div>@endif
            @if ($summary->pointsAmount)<div class="au-row rose">{{ app(\App\Services\Rewards\RewardsService::class)->name() }}<b>−{{ price($summary->pointsAmount) }}</b></div>@endif
            @if ($summary->giftWrap)<div class="au-row">{{ __('aurelle.bag.gift_title') }}<b>{{ __('aurelle.sidebar.complimentary') }}</b></div>@endif
            <div class="au-row">{{ __('aurelle.bag.shipping') }}<b>{{ ($free['pct'] ?? 0) >= 100 || $summary->freeShipping() ? __('aurelle.sidebar.complimentary') : __('aurelle.sidebar.at_checkout') }}</b></div>
            @if (settings()->bool('tax.enabled'))<div class="au-row">{{ settings()->trans('tax.label') ?: __('aurelle.bag.vat') }}<span>{{ settings()->bool('tax.prices_include_tax', true) ? __('aurelle.bag.included') : __('aurelle.sidebar.at_checkout') }}</span></div>@endif
          </div>
          <div class="au-total">{{ __('aurelle.sidebar.total') }}<b>{{ price($summary->discountedSubtotal()) }}</b></div>
          @if ($earns)<div class="au-mini" style="display:flex;gap:8px;align-items:center;margin-top:12px;font-size:12.5px;color:#5F6579"><x-store.icon name="star" :size="16" :stroke="1.6" style="color:#B5606F" />{{ \App\Support\Themes\Aurelle::withHtml('aurelle.bag.earn', ['points' => '<b style="color:#222634">'.e(number_format($earns)).' '.e(app(\App\Services\Rewards\RewardsService::class)->name()).'</b>']) }}</div>@endif
          <a class="au-btn full" href="{{ store_route('checkout') }}" style="margin-top:18px">{{ __('aurelle.sidebar.proceed_to_checkout') }}</a>
          @if ($quarter)<p class="au-mini" style="text-align:center;margin-top:10px">{{ \App\Support\Themes\Aurelle::withHtml('aurelle.bag.tabby', ['amount' => '<b style="color:#222634">'.e($quarter).'</b>']) }}</p>@endif
          @if ($methods)
            <div class="au-pay-marks" style="margin-top:16px">@foreach ($methods as $m)@isset($marks[$m])<span class="au-logo-pay" style="background:{{ $marks[$m][1] }};color:{{ $marks[$m][2] }}">{{ $marks[$m][0] }}</span>@endisset @endforeach</div>
          @endif
          <p class="au-mini" style="text-align:center;margin-top:14px">🔒 {{ __('aurelle.bag.secure') }}</p>
        </div>
      </aside>
    </div>
  @endif

  @if ($recs->isNotEmpty())
    <section style="margin:80px 0 90px">
      <div class="au-eyebrow">{{ __('aurelle.bag.recs_eyebrow') }}</div>
      <h2 class="au-h2">{{ __('aurelle.bag.recs_title') }} <em>{{ __('aurelle.bag.recs_em') }}</em></h2>
      <div class="product-detail__div-93" style="margin-top:28px">
        @foreach ($recs as $p)<x-store.product-card :p="\App\Support\Themes\AurelleCards::card($p)" />@endforeach
      </div>
    </section>
  @endif
</main>
@endsection
