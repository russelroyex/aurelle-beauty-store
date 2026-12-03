{{-- An order's totals as charged (in the order's own currency), for the order page and account. --}}
<div class="au-row">{{ __('aurelle.sidebar.subtotal') }}<b>{{ price_order($order->subtotal, $order) }}</b></div>
@foreach ($order->dealLines() as $deal)<div class="au-row rose">{{ $deal['label'] }}<b>−{{ price_order($deal['amount'], $order) }}</b></div>@endforeach
@unless ($order->discount_total->isZero())<div class="au-row rose">{{ __('aurelle.bag.discount', ['code' => $order->discount_code]) }}<b>−{{ price_order($order->discount_total, $order) }}</b></div>@endunless
@unless ($order->points_total->isZero())<div class="au-row rose">{{ app(\App\Services\Rewards\RewardsService::class)->name() }}<b>−{{ price_order($order->points_total, $order) }}</b></div>@endunless
<div class="au-row">{{ $order->shipping_method_name }}<b>{{ $order->shipping_total->isZero() ? __('aurelle.checkout.free') : price_order($order->shipping_total, $order) }}</b></div>
@unless ($order->payment_fee->isZero())<div class="au-row">{{ __('aurelle.checkout.cod_fee') }}<b>{{ price_order($order->payment_fee, $order) }}</b></div>@endunless
@if ($order->gift_wrap)<div class="au-row">{{ __('aurelle.bag.gift_title') }}<b>{{ __('aurelle.sidebar.complimentary') }}</b></div>@endif
@if (! $order->prices_include_tax && $order->tax_label)<div class="au-row">{{ $order->tax_label }}<b>{{ price_order($order->tax_total, $order) }}</b></div>@endif
<div class="au-total">{{ __('aurelle.sidebar.total') }}<b>{{ price_order($order->grand_total, $order) }}</b></div>
@if ($order->prices_include_tax && $order->tax_label)<p class="au-mini" style="text-align:end;margin-top:4px">{{ __('store.order.tax_included', ['tax' => $order->tax_label, 'amount' => price_order($order->tax_total, $order)]) }}</p>@endif
