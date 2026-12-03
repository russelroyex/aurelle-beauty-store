{{-- Add or edit an address: Country, then State (a list for every country that has one), then
     City typed — the same rules as checkout (App\Support\AddressFields). Changing the country
     reloads the form for that country's states (js/pages.js, data-country-reload). --}}
@extends('storefront.layouts.app')

@section('title', $address->exists ? __('aurelle.account.edit_address') : __('aurelle.sidebar.add_new_address'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
@php
    $allowed = \App\Support\Countries::allowed();
    $country = strtoupper((string) old('country', request('country', $address->country ?: (array_key_exists('AE', $allowed) ? 'AE' : array_key_first($allowed)))));
    $states = $country === 'AE' ? [] : \App\Support\States::of($country);
    $f = fn ($k) => old($k, $address->{$k});
@endphp
<x-store.account active="addresses" :title="$address->exists ? __('aurelle.account.edit_address') : __('aurelle.sidebar.add_new_address')">
  <div class="sidebar__div-153" data-pop="1">
    <h1 class="sidebar__h-154">{{ $address->exists ? __('aurelle.account.edit_address') : __('aurelle.sidebar.add_new_address') }}</h1>
    @if ($errors->any())<p class="au-alert" role="alert">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ $address->exists ? store_route('account.addresses.update', ['address' => $address->id]) : store_route('account.addresses.store') }}" class="sidebar__div-155" data-address-form>
      @csrf
      @if ($address->exists) @method('PUT') @endif
      <input class="sidebar__input-156" name="label" maxlength="40" value="{{ $f('label') }}" placeholder="{{ __('aurelle.account.label') }}" aria-label="{{ __('aurelle.account.label') }}">
      <input class="sidebar__input-157" name="name" required maxlength="120" value="{{ $f('name') ?? auth('web')->user()->name }}" placeholder="{{ __('aurelle.account.full_name') }}" aria-label="{{ __('aurelle.account.full_name') }}" autocomplete="name">
      <select class="sidebar__input-158" name="country" required data-country-reload aria-label="{{ __('aurelle.account.country') }}" autocomplete="country">
        @foreach ($allowed as $code => $name)<option value="{{ $code }}" @selected($code === $country)>{{ $name }}</option>@endforeach
      </select>
      @if ($country === 'AE')
        <select class="sidebar__input-159" name="emirate" required aria-label="{{ __('aurelle.checkout.state') }}">
          @foreach (config('store.emirates') as $e)<option value="{{ $e }}" @selected($f('emirate') === $e)>{{ __('store.emirates.'.$e) }}</option>@endforeach
        </select>
      @elseif ($states !== [])
        <select class="sidebar__input-159" name="region" required aria-label="{{ __('aurelle.checkout.state') }}">
          <option value="">{{ __('aurelle.checkout.state') }}</option>
          @foreach ($states as $s)<option value="{{ $s }}" @selected($f('region') === $s)>{{ $s }}</option>@endforeach
        </select>
      @else
        <input class="sidebar__input-159" name="region" maxlength="100" value="{{ $f('region') }}" placeholder="{{ __('aurelle.checkout.state') }}" aria-label="{{ __('aurelle.checkout.state') }}">
      @endif
      <input class="sidebar__input-156" name="city" required maxlength="100" value="{{ $f('city') }}" placeholder="{{ __('aurelle.checkout.city') }}" aria-label="{{ __('aurelle.checkout.city') }}" autocomplete="address-level2">
      <input class="sidebar__input-157" name="postcode" maxlength="20" value="{{ $f('postcode') }}" placeholder="{{ __('aurelle.checkout.postcode') }}" aria-label="{{ __('aurelle.checkout.postcode') }}" autocomplete="postal-code" dir="ltr">
      <input class="sidebar__input-158" name="address_line" required maxlength="200" value="{{ $f('address_line') }}" placeholder="{{ __('aurelle.checkout.address') }}" aria-label="{{ __('aurelle.checkout.address') }}" autocomplete="address-line1">
      <input class="sidebar__input-159" name="building" maxlength="100" value="{{ $f('building') }}" placeholder="{{ __('aurelle.checkout.building') }}" aria-label="{{ __('aurelle.checkout.building') }}" autocomplete="address-line2">
      <input class="sidebar__input-158" name="phone" type="tel" required value="{{ $f('phone') ?? auth('web')->user()->phone }}" placeholder="{{ __('aurelle.checkout.phone') }}" aria-label="{{ __('aurelle.checkout.phone') }}" autocomplete="tel" dir="ltr">
      <div class="sidebar__div-160"><label class="sidebar__label-161"><input class="sidebar__input-162" type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default))>{{ __('aurelle.account.use_as_default') }}</label></div>
      <div class="sidebar__div-167"><a class="au-link" href="{{ store_route('account.addresses') }}">{{ __('aurelle.account.cancel') }}</a><button class="sidebar__button-168" type="submit">{{ __('aurelle.sidebar.save_changes') }}</button></div>
    </form>
  </div>
</x-store.account>
@endsection
