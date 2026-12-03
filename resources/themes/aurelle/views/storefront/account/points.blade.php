{{-- Glow points: the tier card (the design's), what is usable and on its way, how points work
     (Customers → Glow rewards) and the history. --}}
@extends('storefront.layouts.app')

@php $rewards = app(\App\Services\Rewards\RewardsService::class); $name = fn ($t) => $t['name'][app()->getLocale()] ?? $t['name']['en'] ?? ''; @endphp
@section('title', $rewards->name())
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
<x-store.account active="points" :title="$rewards->name()">
  <div class="sidebar__div-72" data-pop="1">
    <h1 class="sidebar__h-73">{{ $rewards->name() }}</h1>
    <div class="sidebar__div-74">
      <div class="sidebar__div-75">
        <div class="sidebar__div-76" data-spin="1"></div>
        <span class="sidebar__span-77">{{ __('aurelle.account.rewards_tier', ['name' => $rewards->name(), 'tier' => $standing['tier'] ? $name($standing['tier']) : '']) }}</span>
        <span class="sidebar__span-78">{{ number_format($balance) }} <span class="sidebar__span-79">{{ __('aurelle.sidebar.points') }}</span></span>
        <span class="sidebar__span-80"><span class="sidebar__span-81" style="width:{{ $standing['progress'] }}%"></span></span>
        <span class="sidebar__span-82">{{ $standing['next'] ? __('aurelle.account.to_next', ['points' => number_format($standing['to_next']), 'tier' => $name($standing['next']), 'perk' => $standing['next']['perk'][app()->getLocale()] ?? $standing['next']['perk']['en'] ?? '']) : __('aurelle.account.top_tier') }}</span>
      </div>
      <div class="sidebar__div-83"><span class="sidebar__span-84"><x-store.icon name="star" :size="18" /></span><span class="sidebar__span-85">{{ price($rewards->valueOf($balance)) }}</span><span class="sidebar__span-86">{{ __('aurelle.account.worth') }}</span></div>
      <div class="sidebar__div-83"><span class="sidebar__span-84"><x-store.icon name="truck" :size="18" /></span><span class="sidebar__span-85">{{ number_format($pending) }}</span><span class="sidebar__span-86">{{ __('aurelle.account.on_the_way') }}</span></div>
    </div>
    <div class="au-card" style="padding:22px;margin-top:22px">
      <h2 class="au-h3">{{ __('aurelle.account.how_it_works') }}</h2>
      <ul class="au-p" style="padding-inline-start:18px">
        <li>{{ __('aurelle.account.how_earn', ['points' => $rewards->setting('per_unit'), 'days' => $rewards->setting('release_days')]) }}</li>
        <li>{{ __('aurelle.account.how_spend', ['points' => number_format((int) $rewards->setting('step_points')), 'value' => price((string) $rewards->setting('step_value'))]) }}</li>
        @foreach ($rewards->tiers() as $t)@if ($t['min'] > 0)<li>{{ __('aurelle.account.how_tier', ['tier' => $name($t), 'points' => number_format($t['min']), 'perk' => $t['perk'][app()->getLocale()] ?? $t['perk']['en'] ?? '']) }}</li>@endif @endforeach
      </ul>
    </div>
    <div class="sidebar__div-87"><span class="sidebar__span-88">{{ __('aurelle.account.history') }}</span></div>
    @if ($history->isEmpty())
      <p class="au-p">{{ __('aurelle.account.no_history') }}</p>
    @else
      <div style="overflow-x:auto"><table class="au-table">
        <thead><tr><th>{{ __('aurelle.account.date') }}</th><th>{{ __('aurelle.account.what') }}</th><th style="text-align:end">{{ __('aurelle.sidebar.points') }}</th></tr></thead>
        <tbody>@foreach ($history as $h)
          <tr><td>{{ $h->created_at->translatedFormat('M j, Y') }}</td><td>{{ __('aurelle.account.points_'.$h->type) }}@if ($h->order) · {{ $h->order->number }}@elseif ($h->note) · {{ $h->note }}@endif @if ($h->available_at && $h->available_at->isFuture())<span class="au-badge wait">{{ __('aurelle.account.from_date', ['date' => $h->available_at->translatedFormat('M j')]) }}</span>@endif</td><td style="text-align:end;font-weight:600;color:{{ $h->points < 0 ? '#B5606F' : '#3D7A60' }}" dir="ltr">{{ $h->points > 0 ? '+' : '' }}{{ number_format($h->points) }}</td></tr>
        @endforeach</tbody>
      </table></div>
    @endif
  </div>
</x-store.account>
@endsection
