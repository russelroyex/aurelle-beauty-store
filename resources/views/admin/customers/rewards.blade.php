@extends('admin.layouts.app')

@section('title', __('admin.rewards.title'))

@section('content')
    @php $currency = config('store.base_currency'); @endphp
    <x-admin.page-header :title="__('admin.rewards.title')" :subtitle="trans_choice('admin.rewards.members', $members, ['count' => number_format($members)])" />

    <form method="POST" action="{{ route('admin.rewards.update') }}" class="mt-6 space-y-8" x-data="{ tiers: @js(old('tiers', $tiers)) }">
        @csrf @method('PUT')

        <x-admin.form-section :title="__('admin.rewards.programme')" :description="__('admin.rewards.programme_text')">
            <x-admin.toggle name="enabled" :label="__('admin.rewards.enabled')" :checked="old('enabled', $values['enabled'])" />
            <x-admin.translatable-input name="name" :label="__('admin.rewards.name')" :values="(array) $values['name']" required maxlength="40" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="per_unit" type="number" step="0.01" min="0" :label="__('admin.rewards.per_unit', ['currency' => $currency])" :value="$values['per_unit']" required dir="ltr" />
                <x-admin.input name="release_days" type="number" min="0" max="120" :label="__('admin.rewards.release_days')" :value="$values['release_days']" :help="__('admin.rewards.release_days_help')" suffix="days" required dir="ltr" />
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.rewards.spending')" :description="__('admin.rewards.spending_text')">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="step_points" type="number" min="1" :label="__('admin.rewards.step_points')" :value="$values['step_points']" required dir="ltr" />
                <x-admin.input name="step_value" type="number" step="0.01" min="0.01" :label="__('admin.rewards.step_value')" :value="$values['step_value']" :prefix="$currency" required dir="ltr" />
                <x-admin.input name="max_percent" type="number" min="1" max="100" :label="__('admin.rewards.max_percent')" :value="$values['max_percent']" prefix="%" required dir="ltr" />
            </div>
            <x-admin.input name="expire_months" type="number" min="0" max="120" :label="__('admin.rewards.expire_months')" :value="$values['expire_months']" :help="__('admin.rewards.expire_help')" required dir="ltr" class="max-w-xs" />
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.rewards.extra')" :description="__('admin.rewards.extra_text')">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="signup_bonus" type="number" min="0" :label="__('admin.rewards.signup_bonus')" :value="$values['signup_bonus']" required dir="ltr" />
                <x-admin.input name="review_bonus" type="number" min="0" :label="__('admin.rewards.review_bonus')" :value="$values['review_bonus']" :help="__('admin.rewards.review_help')" required dir="ltr" />
                <x-admin.input name="birthday_bonus" type="number" min="0" :label="__('admin.rewards.birthday_bonus')" :value="$values['birthday_bonus']" :help="__('admin.rewards.birthday_help')" required dir="ltr" />
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.rewards.tiers')" :description="__('admin.rewards.tiers_text')">
            <template x-for="(tier, i) in tiers" :key="i">
                <div class="grid gap-3 rounded-lg border border-line p-3 sm:grid-cols-[repeat(2,minmax(0,1fr))_8rem_7rem_auto] sm:items-end">
                    <label class="block"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.tier_name') }} (EN)</span><input class="admin-field" :name="`tiers[${i}][name][en]`" x-model="tier.name.en" required maxlength="30"></label>
                    <label class="block"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.tier_name') }} (AR)</span><input class="admin-field" dir="rtl" :name="`tiers[${i}][name][ar]`" x-model="tier.name.ar" maxlength="30"></label>
                    <label class="block"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.tier_min') }}</span><input type="number" min="0" class="admin-field" dir="ltr" :name="`tiers[${i}][min]`" x-model="tier.min" required></label>
                    <label class="block"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.tier_rate') }}</span><input type="number" step="0.05" min="0" class="admin-field" dir="ltr" :name="`tiers[${i}][rate]`" x-model="tier.rate" required></label>
                    <button type="button" class="h-9 px-2 text-[13px] text-danger-600 underline" x-show="tiers.length > 1" x-on:click="tiers.splice(i, 1)">{{ __('admin.common.remove') }}</button>
                    <label class="block sm:col-span-2"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.tier_perk') }} (EN)</span><input class="admin-field" :name="`tiers[${i}][perk][en]`" x-model="tier.perk.en" maxlength="80"></label>
                    <label class="block sm:col-span-3"><span class="mb-1 block text-[13px] font-medium">{{ __('admin.rewards.tier_perk') }} (AR)</span><input class="admin-field" dir="rtl" :name="`tiers[${i}][perk][ar]`" x-model="tier.perk.ar" maxlength="80"></label>
                </div>
            </template>
            <x-admin.button type="button" variant="secondary" icon="plus" x-show="tiers.length < 6" x-on:click="tiers.push({ name: { en: '', ar: '' }, min: 0, rate: '1', perk: { en: '', ar: '' } })">{{ __('admin.rewards.add_tier') }}</x-admin.button>
            <x-admin.field-error name="tiers" />
        </x-admin.form-section>

        <div><x-admin.button>{{ __('admin.common.save') }}</x-admin.button></div>
    </form>
@endsection
