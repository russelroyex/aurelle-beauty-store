{{-- One order in the account lists (the design's order rows). $o: an Order with items loaded;
     $n: the class numbers for the overview (90…) or the history (103…). Links go through the
     order's private token (OrderAccess). --}}
@php
    $stage = $o->stage();
    $colors = ['delivered' => ['#E6F1EC', '#3D7A60'], 'shipped' => ['#EEF3FA', '#4D6BB0'], 'confirmed' => ['#FBF1E6', '#9A6A2E'], 'awaiting_payment' => ['#FBF1E6', '#9A6A2E'], 'cancelled' => ['#FBF1F2', '#B5606F']][$stage];
    $label = ['delivered' => __('aurelle.order_tracking.delivered'), 'shipped' => __('aurelle.order_tracking.in_transit'), 'confirmed' => __('aurelle.order_tracking.processing'), 'awaiting_payment' => __('store.order.awaiting_payment'), 'cancelled' => __('store.order.cancelled')][$stage];
    [$row, $head, $no, $date, $pics, $pic, $badge, $dot, $foot, $total, $btn] = $n;
@endphp
<div class="sidebar__div-{{ $row }}">
  <div class="sidebar__div-{{ $head }}"><span class="sidebar__span-{{ $no }}">{{ $o->number }}</span><span class="sidebar__span-{{ $date }}">{{ $o->placed_at->timezone(config('store.display_timezone'))->translatedFormat('M j, Y') }}</span></div>
  <div class="sidebar__div-{{ $pics }}">@foreach ($o->items->take(4) as $it)<span class="sidebar__span-{{ $pic }}" @if ($it->image) style="background-image:url({{ $it->image }})" @endif title="{{ $it->name }}"></span>@endforeach</div>
  <div><span class="sidebar__span-{{ $badge }}" style="background:{{ $colors[0] }};color:{{ $colors[1] }}"><span class="sidebar__span-{{ $dot }}"></span>{{ $label }}</span></div>
  <div class="sidebar__div-{{ $foot }}"><span class="sidebar__span-{{ $total }}">{{ price_order($o->grand_total, $o) }}</span><a class="sidebar__button-{{ $btn }}" data-btn href="{{ \App\Support\OrderAccess::url($o, 'orders.show') }}">{{ __('aurelle.sidebar.track') }}</a></div>
</div>
