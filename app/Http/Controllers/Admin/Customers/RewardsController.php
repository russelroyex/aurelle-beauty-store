<?php

namespace App\Http\Controllers\Admin\Customers;

use App\Http\Controllers\Admin\AdminController;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Rewards\RewardsService;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Customers → Glow rewards (the programme's settings), and adjusting one customer's points. */
class RewardsController extends AdminController
{
    public function edit(RewardsService $rewards): View
    {
        return view('admin.customers.rewards', [
            'values' => collect(array_keys(RewardsService::DEFAULTS))->mapWithKeys(fn ($k) => [$k => $rewards->setting($k)])->all(),
            'tiers' => $rewards->tiers(),
            'members' => User::query()->whereHas('rewardPoints')->count(),
        ]);
    }

    public function update(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['boolean'],
            'name.en' => ['required', 'string', 'max:40'],
            'name.ar' => ['nullable', 'string', 'max:40'],
            'per_unit' => ['required', 'numeric', 'min:0', 'max:100'],
            'release_days' => ['required', 'integer', 'min:0', 'max:120'],
            'step_points' => ['required', 'integer', 'min:1', 'max:1000000'],
            'step_value' => ['required', 'numeric', 'min:0.01', 'max:100000', 'decimal:0,2'],
            'max_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'expire_months' => ['required', 'integer', 'min:0', 'max:120'],
            'signup_bonus' => ['required', 'integer', 'min:0', 'max:100000'],
            'review_bonus' => ['required', 'integer', 'min:0', 'max:100000'],
            'birthday_bonus' => ['required', 'integer', 'min:0', 'max:100000'],
            'tiers' => ['required', 'array', 'min:1', 'max:6'],
            'tiers.*.name.en' => ['required', 'string', 'max:30'],
            'tiers.*.name.ar' => ['nullable', 'string', 'max:30'],
            'tiers.*.min' => ['required', 'integer', 'min:0', 'max:10000000', 'distinct'],
            'tiers.*.rate' => ['required', 'numeric', 'min:0', 'max:10'],
            'tiers.*.perk.en' => ['nullable', 'string', 'max:80'],
            'tiers.*.perk.ar' => ['nullable', 'string', 'max:80'],
        ]);
        $data['enabled'] = $request->boolean('enabled');
        $data['name'] = array_filter($data['name']);
        $data['tiers'] = collect($data['tiers'])->map(fn ($t) => ['name' => array_filter($t['name']), 'min' => (int) $t['min'], 'rate' => (string) $t['rate'], 'perk' => array_filter($t['perk'] ?? [])])
            ->sortBy('min')->values()->all();
        $settings->setMany('rewards', $data);

        return back()->with('success', __('admin.settings.saved'));
    }

    /** A customer's page → Glow points → Adjust points. */
    public function adjust(Request $request, User $customer, RewardsService $rewards): RedirectResponse
    {
        $data = $request->validate([
            'points' => ['required', 'integer', 'min:-1000000', 'max:1000000', 'not_in:0'],
            'note' => ['required', 'string', 'max:190'],
        ]);
        if ($data['points'] < 0 && -$data['points'] > $rewards->balance($customer)) {
            return back()->with('error', __('admin.rewards.not_enough', ['balance' => number_format($rewards->balance($customer))]));
        }
        $rewards->adjust($customer, (int) $data['points'], $data['note'], $request->user('admin')?->id);
        AuditLog::record('updated', 'customer', $customer->id, $customer->name, ['points' => [null, $data['points']]]);

        return back()->with('success', __('admin.rewards.adjusted'));
    }
}
