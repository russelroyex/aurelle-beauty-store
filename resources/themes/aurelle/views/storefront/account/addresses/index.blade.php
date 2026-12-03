{{-- Saved addresses (the design's "Saved addresses" panel): edit, remove, make default, add. --}}
@extends('storefront.layouts.app')

@section('title', __('aurelle.sidebar.saved_addresses'))
@section('body_class', 'page-account')
@section('noindex', true)

@section('content')
<x-store.account active="addresses" :title="__('aurelle.sidebar.saved_addresses')">
  <div class="sidebar__div-118" data-pop="1">
    <h1 class="sidebar__h-119">{{ __('aurelle.sidebar.saved_addresses') }}</h1>
    <div class="sidebar__div-120">
      @foreach ($addresses as $a)
        <div class="sidebar__div-121" style="border-color:{{ $a->is_default ? '#222634' : '#E1E8F2' }}">
          <div class="sidebar__div-122"><span class="sidebar__span-123"><span class="sidebar__span-124"><svg class="sidebar__svg-125" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg></span>{{ $a->label ?: $a->name }}</span>@if ($a->is_default)<span class="sidebar__span-126">{{ __('aurelle.account.default') }}</span>@endif</div>
          <span class="sidebar__span-127">{{ $a->name }} · {{ $a->phone }}<br>{{ $a->address_line }}@if ($a->building), {{ $a->building }}@endif<br>{{ $a->city }}, {{ $a->regionName() }}@if ($a->postcode) {{ $a->postcode }}@endif</span>
          <div class="sidebar__div-128">
            <a class="sidebar__button-129" data-btn href="{{ store_route('account.addresses.edit', ['address' => $a->id]) }}">{{ __('aurelle.sidebar.edit') }}</a>
            <form method="POST" action="{{ store_route('account.addresses.destroy', ['address' => $a->id]) }}" data-confirm="{{ __('aurelle.account.remove_address_confirm') }}">@csrf @method('DELETE')<button class="sidebar__button-130" type="submit">{{ __('aurelle.sidebar.remove') }}</button></form>
            @unless ($a->is_default)
              <form method="POST" action="{{ store_route('account.addresses.default', ['address' => $a->id]) }}">@csrf<button class="sidebar__button-129" type="submit">{{ __('aurelle.account.make_default') }}</button></form>
            @endunless
          </div>
        </div>
      @endforeach
      @if ($addresses->count() < \App\Models\CustomerAddress::MAX_PER_CUSTOMER)
        <a class="sidebar__button-131" data-btn href="{{ store_route('account.addresses.create') }}"><svg class="sidebar__svg-132" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>{{ __('aurelle.sidebar.add_new_address') }}</a>
      @endif
    </div>
  </div>
</x-store.account>
@endsection
