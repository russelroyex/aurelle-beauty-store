{{-- Saved cards (the design's "Payment methods" panel). Cards are kept by Stripe when the
     customer pays signed in; only the brand, last four digits and expiry are shown. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.sidebar.payment_methods'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
@php $bgs = ['linear-gradient(135deg,#222634,#3E4458)', 'linear-gradient(135deg,#B5606F,#D98C9A)', 'linear-gradient(135deg,#8A6B44,#C6A477)']; @endphp
<x-store.account active="cards" :title="__('aurelle.sidebar.payment_methods')">
  <div class="sidebar__div-133" data-pop="1">
    <h1 class="sidebar__h-134">{{ __('aurelle.sidebar.payment_methods') }}</h1>
    <div class="sidebar__div-135">
      @foreach ($cards as $i => $c)
        <div class="sidebar__div-136" style="background:{{ $bgs[$i % 3] }}">
          <div class="sidebar__div-137"><span class="sidebar__span-138">{{ mb_strtoupper($c['brand']) }}</span><span class="sidebar__span-139">{{ $c['expired'] ? __('aurelle.account.expired') : ($i === 0 ? __('aurelle.account.default') : '') }}</span></div>
          <span class="sidebar__span-140" dir="ltr">•••• •••• •••• {{ $c['last4'] }}</span>
          <div class="sidebar__div-141"><span>{{ auth('web')->user()->name }}</span><span dir="ltr">{{ $c['exp'] }}</span></div>
          <form method="POST" action="{{ store_route('account.cards.destroy', ['card' => $c['id']]) }}" data-confirm="{{ __('aurelle.account.remove_card_confirm') }}" style="margin-top:10px">@csrf @method('DELETE')<button type="submit" class="au-chip" style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.4)">{{ __('aurelle.sidebar.remove') }}</button></form>
        </div>
      @endforeach
    </div>
    <p class="au-p">{{ $cards === [] ? __('aurelle.account.no_cards') : __('aurelle.account.cards_help') }}</p>
  </div>
</x-store.account>
@endsection
