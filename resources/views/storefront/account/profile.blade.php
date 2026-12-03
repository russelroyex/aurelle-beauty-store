{{-- Profile (name, mobile, e-mail) — base storefront; themes may have their own. --}}
@extends('storefront.layouts.app')
@section('title', __('store.account.title'))
@section('noindex', true)
@section('content')
<div class="mx-auto max-w-xl px-4 py-12">
    <h1 class="text-2xl font-semibold">{{ __('store.auth.full_name') }} · {{ __('store.auth.email') }}</h1>
    @if (session('profile_saved'))<p class="mt-4 text-[15px] text-success" role="status">✓</p>@endif
    <form method="POST" action="{{ store_route('account.profile.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')
        <label class="block"><span class="text-sm">{{ __('store.auth.full_name') }}</span><input name="name" value="{{ old('name', $customer->name) }}" required class="mt-1 w-full rounded-md border border-line px-3 py-2"></label>
        <label class="block"><span class="text-sm">{{ __('store.auth.phone') }}</span><input name="phone" type="tel" value="{{ old('phone', $customer->phone) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2" dir="ltr"></label>
        <label class="block"><span class="text-sm">{{ __('store.auth.email') }}</span><input name="email" type="email" value="{{ old('email', $customer->email) }}" required class="mt-1 w-full rounded-md border border-line px-3 py-2" dir="ltr"></label>
        @if ($errors->any())<p class="text-[15px] text-danger" role="alert">{{ $errors->first() }}</p>@endif
        <button class="rounded-md bg-ink px-5 py-2.5 text-white">{{ __('Save') }}</button>
    </form>
</div>
@endsection
