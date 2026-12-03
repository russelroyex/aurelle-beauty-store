{{-- Create account (the design's Login screen, "Create account" tab). The welcome Glow points
     are given on sign-up (Customers → Glow rewards). --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.login.create_account'))
@section('body_class', 'page-auth')
@section('noindex', true)

@section('content')
<x-store.auth-frame tab="register" :title="__('aurelle.login.create_title')" :sub="__('aurelle.login.create_sub')">
  <form class="login__form-28" method="POST" action="{{ store_route('register.store') }}">
    @csrf
    <input class="login__input-29" type="text" name="name" required maxlength="120" value="{{ old('name') }}" placeholder="{{ __('aurelle.login.full_name') }}" aria-label="{{ __('aurelle.login.full_name') }}" autocomplete="name" autofocus>
    <input class="login__input-30" type="email" name="email" required maxlength="255" value="{{ old('email') }}" placeholder="{{ __('aurelle.login.email_address') }}" aria-label="{{ __('aurelle.login.email_address') }}" autocomplete="email" dir="ltr">
    <input class="login__input-30" type="tel" name="phone" maxlength="30" value="{{ old('phone') }}" placeholder="{{ __('aurelle.login.phone_optional') }}" aria-label="{{ __('aurelle.login.phone_optional') }}" autocomplete="tel" dir="ltr">
    <input class="login__input-31" type="password" name="password" required minlength="8" placeholder="{{ __('aurelle.login.password') }}" aria-label="{{ __('aurelle.login.password') }}" autocomplete="new-password">
    <input class="login__input-31" type="password" name="password_confirmation" required minlength="8" placeholder="{{ __('aurelle.login.password_again') }}" aria-label="{{ __('aurelle.login.password_again') }}" autocomplete="new-password">
    <button class="login__button-36" type="submit">{{ __('aurelle.login.create_account') }}</button>
    <p class="au-mini" style="text-align:center">{{ \App\Support\Themes\Aurelle::withHtml('aurelle.checkout.by_placing_your_order', ['terms' => '<a href="'.e(store_route('pages.show', ['slug' => 'terms-and-conditions'])).'">'.e(__('aurelle.checkout.terms')).'</a>', 'privacy' => '<a href="'.e(store_route('pages.show', ['slug' => 'privacy-policy'])).'">'.e(__('aurelle.checkout.privacy')).'</a>']) }}</p>
  </form>
</x-store.auth-frame>
@endsection
