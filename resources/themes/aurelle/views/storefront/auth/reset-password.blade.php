{{-- Choose a new password (from the emailed link). --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.login.reset_title'))
@section('body_class', 'page-auth')
@section('noindex', true)

@section('content')
<x-store.auth-frame tab="other" :title="__('aurelle.login.reset_title')" :sub="__('aurelle.login.reset_sub')">
  <form class="login__form-28" method="POST" action="{{ store_route('password.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token ?? request()->route('token') }}">
    <input class="login__input-30" type="email" name="email" required maxlength="255" value="{{ old('email', $email ?? request('email')) }}" placeholder="{{ __('aurelle.login.email_address') }}" aria-label="{{ __('aurelle.login.email_address') }}" autocomplete="email" dir="ltr">
    <input class="login__input-31" type="password" name="password" required minlength="8" placeholder="{{ __('aurelle.login.new_password') }}" aria-label="{{ __('aurelle.login.new_password') }}" autocomplete="new-password" autofocus>
    <input class="login__input-31" type="password" name="password_confirmation" required minlength="8" placeholder="{{ __('aurelle.login.password_again') }}" aria-label="{{ __('aurelle.login.password_again') }}" autocomplete="new-password">
    <button class="login__button-36" type="submit">{{ __('aurelle.login.save_password') }}</button>
  </form>
</x-store.auth-frame>
@endsection
