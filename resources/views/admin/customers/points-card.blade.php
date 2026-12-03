{{-- Customers → a customer: their Glow points (Customers → Glow rewards), history and "Adjust points". --}}
@php
    $rewards = app(\App\Services\Rewards\RewardsService::class);
    $balance = $rewards->balance($customer);
    $pending = $rewards->pending($customer);
    $standing = $rewards->standing($customer);
    $history = $customer->rewardPoints()->with('order:id,number')->limit(8)->get();
    $locale = app()->getLocale();
@endphp
<x-admin.card>
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-sm font-semibold text-ink-strong">{{ $rewards->name($locale) }}</h2>
        @if ($standing['tier'])
            <x-admin.badge tone="info">{{ $standing['tier']['name'][$locale] ?? $standing['tier']['name']['en'] ?? '' }}</x-admin.badge>
        @endif
    </div>
    <div class="mt-3 flex flex-wrap gap-8">
        <div>
            <p class="text-2xl font-semibold text-ink-strong">{{ number_format($balance) }}</p>
            <p class="text-[13px] text-muted">{{ __('admin.rewards.usable', ['value' => price_admin($rewards->valueOf($balance))]) }}</p>
        </div>
        @if ($pending)
            <div>
                <p class="text-2xl font-semibold text-ink-strong">{{ number_format($pending) }}</p>
                <p class="text-[13px] text-muted">{{ __('admin.rewards.pending') }}</p>
            </div>
        @endif
    </div>
    @if ($standing['next'])
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-canvas"><span class="block h-full rounded-full bg-brand-600" style="width: {{ $standing['progress'] }}%"></span></div>
        <p class="mt-1 text-[13px] text-muted">{{ __('admin.rewards.to_next', ['points' => number_format($standing['to_next']), 'tier' => $standing['next']['name'][$locale] ?? $standing['next']['name']['en'] ?? '']) }}</p>
    @endif

    @if ($history->isNotEmpty())
        <div class="mt-4 overflow-x-auto rounded-lg border border-line">
            <table class="w-full text-[13px]">
                <thead class="bg-subdued text-start text-xs text-muted">
                    <tr><th class="px-3 py-2 text-start font-medium">{{ __('admin.common.date') }}</th><th class="px-3 py-2 text-start font-medium">{{ __('admin.rewards.what') }}</th><th class="px-3 py-2 text-end font-medium">{{ __('admin.rewards.points') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($history as $row)
                        <tr>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $row->created_at->timezone(config('store.display_timezone'))->translatedFormat('j M Y') }}</td>
                            <td class="px-3 py-2">{{ __('admin.rewards.types.'.$row->type) }}@if ($row->order) · <a href="{{ route('admin.orders.show', $row->order_id) }}" class="text-brand-600 hover:underline">{{ $row->order->number }}</a>@elseif ($row->type === 'adjusted' && $row->note) · {{ $row->note }}@endif</td>
                            <td class="px-3 py-2 text-end font-medium {{ $row->points >= 0 ? 'text-success-600' : 'text-danger-600' }}" dir="ltr">{{ $row->points > 0 ? '+' : '' }}{{ number_format($row->points) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.customers.points', $customer) }}" class="mt-4 flex flex-wrap items-end gap-2" x-data="{ open: false }">
        @csrf
        <x-admin.button type="button" variant="secondary" x-show="! open" x-on:click="open = true">{{ __('admin.rewards.adjust') }}</x-admin.button>
        <template x-if="open">
            <div class="flex w-full flex-wrap items-end gap-2">
                <label class="block"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.points') }}</span><input type="number" name="points" required min="-1000000" max="1000000" step="1" class="admin-field w-32" dir="ltr" placeholder="+200 / -100"></label>
                <label class="block min-w-48 flex-1"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.reason') }}</span><input type="text" name="note" required maxlength="190" class="admin-field"></label>
                <x-admin.button>{{ __('admin.common.save') }}</x-admin.button>
            </div>
        </template>
    </form>
</x-admin.card>
