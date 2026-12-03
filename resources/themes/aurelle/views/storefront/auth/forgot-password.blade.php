{{-- Forgot password: the Login screen asking for the email to send a reset link to. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.login.forgot_password'))
@section('body_class', 'page-auth')
@section('noindex', true)

@section('content')
<x-store.auth-frame tab="other" :title="__('aurelle.login.forgot_title')" :sub="__('aurelle.login.forgot_sub')">
  <form class="login__form-28" method="POST" action="{{ store_route('password.email') }}">
    @csrf
    <input class="login__input-30" type="email" name="email" required maxlength="255" value="{{ old('email') }}" placeholder="{{ __('aurelle.login.email_address') }}" aria-label="{{ __('aurelle.login.email_address') }}" autocomplete="email" dir="ltr" autofocus>
    <button class="login__button-36" type="submit">{{ __('aurelle.login.send_link') }}</button>
    <a class="login__button-35" data-btn href="{{ store_route('login') }}" style="text-align:center">{{ __('aurelle.login.back_to_sign_in') }}</a>
  </form>
</x-store.auth-frame>
@endsection
