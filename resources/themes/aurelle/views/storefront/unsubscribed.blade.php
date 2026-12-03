{{-- After "unsubscribe" in an email: a short confirmation in the design's empty-state look. --}}
@extends('storefront.layouts.app')

@section('title', __('store.reminder.unsubscribed_title'))
@section('noindex', true)

@section('content')
<main class="au-wrap"><div class="au-card au-empty" style="margin:48px auto 90px;max-width:620px">
  <div class="au-empty-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20 6 9 17l-5-5"/></svg></div>
  <h1 class="au-h3">{{ __('store.reminder.unsubscribed_title') }}</h1>
  <p class="au-p">{{ __('store.reminder.unsubscribed_text', ['email' => $email]) }}</p>
  <a class="au-btn" href="{{ store_route('home') }}">{{ __('store.cart.continue') }} →</a>
</div></main>
@endsection
