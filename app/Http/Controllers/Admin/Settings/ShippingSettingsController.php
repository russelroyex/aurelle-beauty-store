<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Admin\AdminController;
use App\Http\Requests\Admin\Settings\ShippingSettingsRequest;
use App\Services\Settings\SettingsService;
use App\Services\Shipping\AramexCarrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShippingSettingsController extends AdminController
{
    public function edit(SettingsService $settings, AramexCarrier $aramex): View
    {
        return view('admin.settings.shipping', [
            'values' => $settings->group('shipping'),
            'aramexConfigured' => $aramex->isConfigured(),
            'ups' => app(\App\Services\Shipping\UpsCarrier::class),
            'countries' => \App\Support\Countries::all(),
        ]);
    }

    public function update(ShippingSettingsRequest $request, SettingsService $settings): RedirectResponse
    {
        $data = $request->validated();
        $data['flat_name'] = array_filter($data['flat_name']);
        $data['flat_description'] = array_filter($data['flat_description'] ?? []);
        $data['express_name'] = array_filter($data['express_name'] ?? []);
        $data['ups_services'] = array_values($data['ups_services'] ?? []);
        $data['country_rates'] = collect($data['country_rates'] ?? [])->map(fn ($r) => [
            'country' => $r['country'], 'standard' => $r['standard'], 'free_over' => $r['free_over'] ?? null, 'express' => $r['express'] ?? null,
            'standard_note' => array_filter($r['standard_note'] ?? []), 'express_note' => array_filter($r['express_note'] ?? []),
            'carriers' => array_values($r['carriers'] ?? []),
        ])->values()->all();
        \Illuminate\Support\Facades\Cache::flush();   // cached carrier quotes belong to the old settings
        $settings->setMany('shipping', $data + ['reviewed_at' => now()->toIso8601String()]);

        return back()->with('success', __('admin.settings.saved'));
    }
}
