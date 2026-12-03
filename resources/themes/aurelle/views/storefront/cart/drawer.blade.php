{{-- The bag drawer's contents (sidebar__aside-313), loaded by js/theme.js from /cart/drawer. --}}
@php
    $lines = \App\Support\Themes\AurelleBag::lines($summary);
    $free = \App\Support\Themes\AurelleBag::freeDelivery($summary);
@endphp
    <div class="sidebar__div-314">
      <div class="sidebar__div-315"><a href="{{ store_route('cart') }}" style="color:inherit">{{ __('aurelle.sidebar.your_bag') }}</a> <span class="sidebar__span-316">{{ __('aurelle.sidebar.cartcount', ['cartCount' => $summary->count]) }}</span></div>
      <button class="sidebar__button-317" type="button" aria-label="{{ __('aurelle.sidebar.close_bag') }}" data-close-cart>×</button>
    </div>
    @if ($free)
      <div class="sidebar__div-318">
        <div>{{ $free['msg'] }}</div>
        <div class="sidebar__div-319"><div class="sidebar__div-320" style="width:{{ $free['pct'] }}%"></div></div>
      </div>
    @endif
    <div class="sidebar__div-321">
      @if ($summary->isEmpty())
        <div class="sidebar__div-322">
          <div class="au-empty-ico" aria-hidden="true"><x-store.icon name="bag" :size="30" :stroke="1.5" /></div>
          <div class="sidebar__div-323">{{ __('aurelle.sidebar.your_bag_is_empty') }}</div>
          <p class="sidebar__p-324">{{ __('aurelle.sidebar.start_with_our_most') }}</p>
          <a class="sidebar__button-325" data-btn href="{{ store_route('shop', ['sort' => 'rating']) }}">{{ __('aurelle.sidebar.shop_best_sellers') }}</a>
        </div>
      @endif
      @foreach ($lines as $c)
        <div class="sidebar__div-326" data-line="{{ $c['id'] }}">
          <a class="sidebar__div-327" href="{{ $c['url'] }}" style="background-image:{{ $c['bg'] }}" aria-label="{{ $c['name'] }}"></a>
          <div class="sidebar__div-328">
            <div class="sidebar__div-329">{{ $c['brand'] }}</div>
            <div class="sidebar__div-330">{{ $c['name'] }}</div>
            <div class="sidebar__div-331">{{ $c['size'] }}</div>
            <div class="sidebar__div-332">
              <div class="sidebar__div-333">
                <button class="sidebar__button-334" type="button" aria-label="{{ __('aurelle.sidebar.decrease') }}" data-qty="{{ $c['qty'] - 1 }}" data-qty-url="{{ $c['update'] }}">−</button>
                <span class="sidebar__span-335">{{ $c['qty'] }}</span>
                <button class="sidebar__button-336" type="button" aria-label="{{ __('aurelle.sidebar.increase') }}" data-qty="{{ $c['qty'] + 1 }}" data-qty-url="{{ $c['update'] }}" @disabled($c['max'] !== null && $c['qty'] >= $c['max'])>+</button>
              </div>
              <div class="sidebar__div-337">{{ $c['lineStr'] }}</div>
            </div>
            <button class="sidebar__button-338" type="button" data-remove-url="{{ $c['remove'] }}">{{ __('aurelle.sidebar.remove') }}</button>
          </div>
        </div>
      @endforeach
    </div>
    @unless ($summary->isEmpty())
      <div class="sidebar__div-339">
        <form class="sidebar__div-340" method="POST" action="{{ $summary->discount ? store_route('cart.discount.remove') : store_route('cart.discount') }}" data-drawer-form>
          @csrf
          @if ($summary->discount)
            @method('DELETE')
            <input class="sidebar__input-341" value="{{ $summary->discount->code }}" readonly aria-label="{{ __('aurelle.sidebar.coupon_code') }}">
            <button class="sidebar__button-342" type="submit">{{ __('aurelle.sidebar.remove') }}</button>
          @else
            <input class="sidebar__input-341" name="code" required maxlength="40" placeholder="{{ __('aurelle.sidebar.coupon_code') }}" aria-label="{{ __('aurelle.sidebar.coupon_code') }}">
            <button class="sidebar__button-342" type="submit">{{ __('aurelle.sidebar.apply') }}</button>
          @endif
        </form>
        <div class="sidebar__div-343" data-drawer-error hidden style="color:#B5606F"></div>
        <div class="sidebar__div-344"><span>{{ __('aurelle.sidebar.subtotal') }}</span><span>{{ price($summary->subtotal) }}</span></div>
        @foreach ($summary->promotions as $deal)
          <div class="sidebar__div-345"><span>{{ $deal['name'][app()->getLocale()] ?? $deal['name']['en'] }}</span><span>−{{ price($deal['amount']) }}</span></div>
        @endforeach
        @if ($summary->discountAmount)<div class="sidebar__div-345"><span>{{ $summary->discount->code }}</span><span>−{{ price($summary->discountAmount) }}</span></div>@endif
        @if ($summary->pointsAmount)<div class="sidebar__div-345"><span>{{ app(\App\Services\Rewards\RewardsService::class)->name() }}</span><span>−{{ price($summary->pointsAmount) }}</span></div>@endif
        <div class="sidebar__div-346"><span>{{ __('aurelle.sidebar.estimated_shipping') }}</span><span>{{ ($free['pct'] ?? 0) >= 100 || $summary->freeShipping() ? __('aurelle.sidebar.complimentary') : __('aurelle.sidebar.at_checkout') }}</span></div>
        <div class="sidebar__div-347"><span>{{ __('aurelle.sidebar.total') }}</span><span>{{ price($summary->discountedSubtotal()) }}</span></div>
        <a class="sidebar__button-348" data-btn href="{{ store_route('checkout') }}">{{ __('aurelle.sidebar.proceed_to_checkout') }}</a>
        <button class="sidebar__button-349" type="button" data-close-cart>{{ __('aurelle.sidebar.continue_shopping') }}</button>
      </div>
    @endunless
