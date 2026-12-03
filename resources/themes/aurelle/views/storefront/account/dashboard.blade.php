{{-- Account overview: the design's welcome panel — Glow tier card, three counts, recent orders.
     Reads only through the signed-in customer. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.account.my_account'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
@php
    $user = auth('web')->user();
    $rewards = app(\App\Services\Rewards\RewardsService::class);
    $standing = $rewards->enabled() ? $rewards->standing($user) : null;
    $name = fn ($t) => $t['name'][app()->getLocale()] ?? $t['name']['en'] ?? '';
    $recent = $user->orders()->with('items')->latest('placed_at')->limit(3)->get();
    $stats = [
        ['box', number_format($user->orders()->count()), __('aurelle.account.stat_orders')],
        ['heart', number_format(count(app(\App\Services\Wishlist\WishlistService::class)->ids())), __('aurelle.account.stat_saved')],
        ['star', number_format(\App\Models\ProductReview::query()->where('user_id', $user->id)->count()), __('aurelle.account.stat_reviews')],
    ];
@endphp
<x-store.account active="dashboard">
  <div class="sidebar__div-72" data-pop="1">
    <h1 class="sidebar__h-73">{{ __('aurelle.account.welcome', ['name' => \Illuminate\Support\Str::before(trim($user->name).' ', ' ')]) }}</h1>
    <div class="sidebar__div-74">
      @if ($standing)
        <a class="sidebar__div-75" href="{{ Route::has('account.points') ? store_route('account.points') : '#' }}">
          <div class="sidebar__div-76" data-spin="1"></div>
          <span class="sidebar__span-77">{{ __('aurelle.account.rewards_tier', ['name' => $rewards->name(), 'tier' => $standing['tier'] ? $name($standing['tier']) : '']) }}</span>
          <span class="sidebar__span-78">{{ number_format($rewards->balance($user)) }} <span class="sidebar__span-79">{{ __('aurelle.sidebar.points') }}</span></span>
          <span class="sidebar__span-80"><span class="sidebar__span-81" style="width:{{ $standing['progress'] }}%"></span></span>
          <span class="sidebar__span-82">{{ $standing['next'] ? __('aurelle.account.to_next', ['points' => number_format($standing['to_next']), 'tier' => $name($standing['next']), 'perk' => $standing['next']['perk'][app()->getLocale()] ?? $standing['next']['perk']['en'] ?? '']) : __('aurelle.account.top_tier') }}</span>
        </a>
      @endif
      @foreach ($stats as [$icon, $v, $l])<div class="sidebar__div-83"><span class="sidebar__span-84"><x-store.icon :name="$icon" :size="18" /></span><span class="sidebar__span-85">{{ $v }}</span><span class="sidebar__span-86">{{ $l }}</span></div>@endforeach
    </div>
    <div class="sidebar__div-87"><span class="sidebar__span-88">{{ __('aurelle.sidebar.recent_orders') }}</span>@if ($recent->isNotEmpty())<a class="sidebar__button-89" data-btn href="{{ store_route('account.orders') }}">{{ __('aurelle.sidebar.view_all') }}</a>@endif</div>
    @forelse ($recent as $o)
      @include('storefront.account.order-row', ['o' => $o, 'n' => [90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100]])
    @empty
      <div class="au-empty"><div class="au-empty-ico" aria-hidden="true"><x-store.icon name="box" :size="30" :stroke="1.5" /></div><h2 class="au-h3">{{ __('aurelle.account.no_orders') }}</h2><p class="au-p">{{ __('aurelle.account.no_orders_text') }}</p><a class="au-btn" href="{{ store_route('shop') }}">{{ __('aurelle.bag.start_shopping') }} →</a></div>
    @endforelse
  </div>
</x-store.account>
@endsection
