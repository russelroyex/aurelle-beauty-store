{{-- Start a return or exchange (from the order's private page, within the return window). --}}
@extends('storefront.layouts.app')

@section('title', __('store.returns.title', ['number' => $order->number]))
@section('body_class', 'page-return')
@section('noindex', true)

@section('content')
<main class="au-wrap" style="max-width:860px;padding-bottom:90px">
  <nav class="au-crumb" aria-label="{{ __('aurelle.common.breadcrumb') }}"><a href="{{ \App\Support\OrderAccess::url($order) }}">{{ __('store.order.title', ['number' => $order->number]) }}</a><span>/</span><b>{{ __('store.returns.heading') }}</b></nav>
  <div class="au-eyebrow" style="margin-top:18px">{{ __('aurelle.returns.eyebrow') }}</div>
  <h1 class="au-h1">{{ __('store.returns.heading') }}</h1>
  <p class="au-p">{{ __('store.returns.intro', ['days' => $days]) }}</p>
  @if ($errors->any())<p class="au-alert" role="alert" style="margin-top:18px">{{ $errors->first() }}</p>@endif
  <form method="POST" action="{{ \App\Support\OrderAccess::url($order, 'returns.store') }}" class="au-card" style="padding:clamp(18px,3vw,32px);margin-top:24px">
    @csrf
    <fieldset style="border:0;padding:0;margin:0">
      <legend class="au-h3">{{ __('store.returns.which') }}</legend>
      @foreach ($order->items as $item)
        @php $max = $returnable[$item->id] ?? 0; @endphp
        <div class="au-line" style="grid-template-columns:72px minmax(0,1fr) auto">
          <span class="au-line-img" style="height:84px;@if ($item->image) background-image:url({{ $item->image }}) @endif"></span>
          <div><span class="au-line-name">{{ $item->name }}</span><span class="au-mini">{{ $item->variant_title }}@if ($item->variant_title) · @endif{{ __('store.order.qty', ['count' => $item->quantity]) }}</span></div>
          @if ($max > 0)
            <select class="au-input" style="width:auto" name="items[{{ $item->id }}]" aria-label="{{ __('store.returns.quantity_for', ['name' => $item->name]) }}">
              @for ($q = 0; $q <= $max; $q++)<option value="{{ $q }}" @selected((int) old("items.{$item->id}") === $q)>{{ $q }}</option>@endfor
            </select>
          @else
            <span class="au-mini">{{ __('store.returns.already_requested') }}</span>
          @endif
        </div>
      @endforeach
    </fieldset>
    <fieldset style="border:0;padding:0;margin:24px 0 0">
      <legend class="au-h3">{{ __('store.returns.resolution') }}</legend>
      @foreach (['refund', 'exchange'] as $option)
        <label class="au-check" style="margin-top:12px"><input type="radio" name="resolution" value="{{ $option }}" @checked(old('resolution', 'refund') === $option)><span><b style="color:#222634">{{ __("store.returns.resolutions.{$option}") }}</b><span class="au-mini" style="display:block">{{ __("store.returns.resolutions_help.{$option}") }}</span></span></label>
      @endforeach
    </fieldset>
    <label class="au-label" for="reason">{{ __('store.returns.reason') }}</label>
    <select id="reason" name="reason" required class="au-input">
      @foreach (\App\Models\ReturnRequest::REASONS as $reason)<option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __("store.returns.reasons.{$reason}") }}</option>@endforeach
    </select>
    <label class="au-label" for="note">{{ __('store.returns.note') }} <span class="au-muted">({{ __('store.common.optional') }})</span></label>
    <textarea id="note" name="note" rows="3" maxlength="1000" class="au-input" placeholder="{{ __('store.returns.note_placeholder') }}">{{ old('note') }}</textarea>
    <button class="au-btn" type="submit" style="margin-top:22px">{{ __('store.returns.submit') }}</button>
  </form>
</main>
@endsection
