{{-- Account settings (the design's "Account settings" panel): name, email, phone and birthday
     (for the birthday Glow points). --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.sidebar.account_settings'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
@php [$first, $last] = array_pad(explode(' ', trim($customer->name), 2), 2, ''); @endphp
<x-store.account active="profile" :title="__('aurelle.sidebar.account_settings')">
  <div class="sidebar__div-153" data-pop="1">
    <h1 class="sidebar__h-154">{{ __('aurelle.sidebar.account_settings') }}</h1>
    @if (session('profile_saved'))<p class="au-ok" role="status">{{ __('aurelle.account.saved') }}</p>@endif
    @if ($errors->any())<p class="au-alert" role="alert">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ store_route('account.profile.update') }}" class="sidebar__div-155">
      @csrf @method('PUT')
      <input class="sidebar__input-156" name="name" required maxlength="120" value="{{ old('name', $customer->name) }}" placeholder="{{ __('aurelle.account.full_name') }}" aria-label="{{ __('aurelle.account.full_name') }}" autocomplete="name">
      <input class="sidebar__input-158" type="email" name="email" required maxlength="255" value="{{ old('email', $customer->email) }}" placeholder="{{ __('aurelle.sidebar.email') }}" aria-label="{{ __('aurelle.sidebar.email') }}" autocomplete="email" dir="ltr">
      <input class="sidebar__input-159" type="tel" name="phone" value="{{ old('phone', $customer->phone) }}" placeholder="{{ __('aurelle.sidebar.phone') }}" aria-label="{{ __('aurelle.sidebar.phone') }}" autocomplete="tel" dir="ltr">
      <label class="au-label" for="birthday" style="margin:0">{{ __('aurelle.account.birthday') }} <span class="au-muted">{{ __('aurelle.account.birthday_help') }}</span></label>
      <input id="birthday" class="sidebar__input-157" type="date" name="birthday" value="{{ old('birthday', $customer->birthday?->format('Y-m-d')) }}" max="{{ now()->subDay()->format('Y-m-d') }}" dir="ltr">
      <div class="sidebar__div-167"><button class="sidebar__button-168" type="submit">{{ __('aurelle.sidebar.save_changes') }}</button></div>
    </form>
    <p class="au-mini" style="margin-top:18px"><a href="{{ store_route('password.request') }}">{{ __('aurelle.account.change_password') }}</a></p>
  </div>
</x-store.account>
@endsection
