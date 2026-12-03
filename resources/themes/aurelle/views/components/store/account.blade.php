@props(['active', 'title' => null])
{{-- The design's Account screen frame: the side menu (with counts) and the panel for one page.
     $active: dashboard | orders | track | wishlist | addresses | cards | reviews | points | profile. --}}
@php
    $user = auth('web')->user();
    $rewards = app(\App\Services\Rewards\RewardsService::class);
    $standing = $rewards->enabled() ? $rewards->standing($user) : null;
    $tier = $standing['tier']['name'][app()->getLocale()] ?? $standing['tier']['name']['en'] ?? null;
    $initials = mb_strtoupper(collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    $nav = array_filter([
        ['dashboard', __('aurelle.account.overview'), 'grid', store_route('account.dashboard'), ''],
        ['orders', __('aurelle.account.orders'), 'box', store_route('account.orders'), $user->orders()->count() ?: ''],
        ['track', __('aurelle.account.track'), 'truck', store_route('track-order'), ''],
        Route::has('account.wishlist') ? ['wishlist', __('aurelle.account.wishlist'), 'heart', store_route('account.wishlist'), count(app(\App\Services\Wishlist\WishlistService::class)->ids()) ?: ''] : null,
        ['addresses', __('aurelle.account.addresses'), 'pin', store_route('account.addresses'), $user->addresses()->count() ?: ''],
        Route::has('account.cards') && app(\App\Services\Payments\StripeGateway::class)->isConfigured() ? ['cards', __('aurelle.account.cards'), 'card', store_route('account.cards'), ''] : null,
        Route::has('account.reviews') ? ['reviews', __('aurelle.account.reviews'), 'star', store_route('account.reviews'), \App\Models\ProductReview::query()->where('user_id', $user->id)->count() ?: ''] : null,
        Route::has('account.points') && $rewards->enabled() ? ['points', $rewards->name(), 'flask', store_route('account.points'), ''] : null,
        ['profile', __('aurelle.account.settings'), 'gear', store_route('account.profile'), ''],
    ]);
@endphp
<main class="account-section" data-screen-label="Account">
  <div class="account__div-2"><a class="account__button-3" data-btn href="{{ store_route('home') }}">{{ __('aurelle.account.home') }}</a><span>/</span>@if ($active !== 'dashboard')<a href="{{ store_route('account.dashboard') }}">{{ __('aurelle.account.my_account') }}</a><span>/</span>@endif<span class="account__span-4">{{ $title ?? __('aurelle.account.my_account') }}</span></div>
  <div class="account__div-5">
    <aside class="sidebar__aside-58" aria-label="{{ __('aurelle.account.my_account') }}">
      <div class="sidebar__div-59">
        <span class="sidebar__span-60">{{ $initials }}</span>
        <span class="sidebar__span-61"><span class="sidebar__span-62">{{ $user->name }}</span>@if ($tier)<span class="sidebar__span-63">{{ __('aurelle.account.tier_line', ['tier' => $tier, 'points' => number_format($rewards->balance($user))]) }}</span>@endif</span>
      </div>
      @foreach ($nav as [$key, $label, $icon, $url, $count])
        @php $on = $key === $active; @endphp
        <a class="sidebar__button-64" data-btn href="{{ $url }}" style="background:{{ $on ? '#222634' : 'transparent' }};color:{{ $on ? '#FFFFFF' : '#222634' }}" @if ($on) aria-current="page" @endif>
          <span class="sidebar__span-65" style="background:{{ $on ? '#F2B8C3' : '#F2F5FA' }};color:{{ $on ? '#222634' : '#B5606F' }}"><x-store.icon :name="$icon" :size="16" /></span><span class="sidebar__span-66">{{ $label }}</span><span class="sidebar__span-67">{{ $count }}</span>
        </a>
      @endforeach
      <form method="POST" action="{{ store_route('logout') }}">@csrf
        <button class="sidebar__button-68" type="submit"><span class="sidebar__span-69"><svg class="sidebar__svg-70" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5"></path><path d="M21 12H9"></path></svg></span>{{ __('aurelle.sidebar.sign_out') }}</button>
      </form>
    </aside>
    <div class="sidebar__div-71">
      @if (session('store_toast') === null && session('status'))<p class="au-ok" role="status">{{ session('status') }}</p>@endif
      {{ $slot }}
    </div>
  </div>
</main>
