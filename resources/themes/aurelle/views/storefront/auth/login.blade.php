{{-- Sign in (the design's Login screen, "Sign in" tab). --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.login.sign_in'))
@section('body_class', 'page-auth')
@section('noindex', true)

@section('content')
<x-store.auth-frame tab="signin" :title="__('aurelle.login.welcome_back')" :sub="__('aurelle.login.sign_in_sub')">
  <form class="login__form-28" method="POST" action="{{ store_route('login.store') }}">
    @csrf
    <input class="login__input-30" type="email" name="email" required maxlength="255" value="{{ old('email') }}" placeholder="{{ __('aurelle.login.email_address') }}" aria-label="{{ __('aurelle.login.email_address') }}" autocomplete="email" dir="ltr" autofocus>
    <input class="login__input-31" type="password" name="password" required placeholder="{{ __('aurelle.login.password') }}" aria-label="{{ __('aurelle.login.password') }}" autocomplete="current-password">
    <div class="login__div-32">
      <label class="login__label-33"><input class="login__input-34" type="checkbox" name="remember" value="1" @checked(old('remember', true))>{{ __('aurelle.login.keep_me_signed_in') }}</label>
      <a class="login__button-35" data-btn href="{{ store_route('password.request') }}">{{ __('aurelle.login.forgot_password') }}</a>
    </div>
    <button class="login__button-36" type="submit">{{ __('aurelle.login.sign_in') }}</button>
  </form>
</x-store.auth-frame>
@endsection
