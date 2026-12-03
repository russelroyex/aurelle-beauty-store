{{-- Track an order by number + checkout e-mail — base storefront; themes may have their own. --}}
@extends('storefront.layouts.app')
@section('title', __('store.track.title'))
@section('noindex', true)
@section('content')
<div class="mx-auto max-w-xl px-4 py-12">
    <h1 class="text-2xl font-semibold">{{ __('store.track.title') }}</h1>
    <form method="POST" action="{{ store_route('track-order.lookup') }}" class="mt-6 space-y-4">
        @csrf
        <label class="block"><span class="text-sm">{{ __('store.track.number') }}</span><input name="number" value="{{ old('number', request('number')) }}" required class="mt-1 w-full rounded-md border border-line px-3 py-2" dir="ltr"></label>
        <label class="block"><span class="text-sm">{{ __('store.auth.email') }}</span><input name="email" type="email" value="{{ old('email', request('email')) }}" required class="mt-1 w-full rounded-md border border-line px-3 py-2" dir="ltr"></label>
        @if ($errors->any() || ! empty($notFound))<p class="text-[15px] text-danger" role="alert">{{ $errors->first() ?: __('store.track.not_found') }}</p>@endif
        <button class="rounded-md bg-ink px-5 py-2.5 text-white">{{ __('store.track.title') }}</button>
    </form>
    @if ($order)
        <p class="mt-8"><a class="underline" href="{{ store_route('orders.show', ['token' => $order->access_token]) }}">{{ __('store.order.title', ['number' => $order->number]) }}</a></p>
    @endif
</div>
@endsection
