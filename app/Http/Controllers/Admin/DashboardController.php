<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Services\Currency\CurrencyService;
use App\Services\Settings\SettingsService;
use Illuminate\View\View;

class DashboardController extends AdminController
{
    public function __invoke(SettingsService $settings, CurrencyService $currencies): View
    {
        $setupSteps = [
            [
                'title' => __('admin.dashboard.steps.details.title'),
                'text' => __('admin.dashboard.steps.details.text'),
                'done' => filled($settings->get('general.store_email')) && filled($settings->get('general.store_phone')),
                'url' => route('admin.settings.general.edit'),
                'icon' => 'store',
            ],
            [
                'title' => __('admin.dashboard.steps.tax.title'),
                'text' => __('admin.dashboard.steps.tax.text'),
                'done' => filled($settings->get('tax.reviewed_at')),
                'url' => route('admin.settings.tax.edit'),
                'icon' => 'receipt',
            ],
            [
                'title' => __('admin.dashboard.steps.currencies.title'),
                'text' => __('admin.dashboard.steps.currencies.text'),
                'done' => filled($settings->get('currencies.reviewed_at')),
                'url' => route('admin.settings.currencies.index'),
                'icon' => 'coins',
            ],
            [
                'title' => __('admin.dashboard.steps.products.title'),
                'text' => __('admin.dashboard.steps.products.text'),
                'done' => Product::query()->exists(),
                'url' => route('admin.products.create'),
                'icon' => 'package',
            ],
            ['title' => __('admin.dashboard.steps.payments.title'), 'text' => __('admin.dashboard.steps.payments.text'), 'done' => filled($settings->get('payments.reviewed_at')), 'url' => route('admin.settings.payments.edit'), 'icon' => 'credit-card'],
            ['title' => __('admin.dashboard.steps.shipping.title'), 'text' => __('admin.dashboard.steps.shipping.text'), 'done' => filled($settings->get('shipping.reviewed_at')), 'url' => route('admin.settings.shipping.edit'), 'icon' => 'truck'],
        ];

        $admin = request()->user('admin');

        return view('admin.dashboard.index', [
            'setupSteps' => $setupSteps,
            'completedSteps' => collect($setupSteps)->where('done', true)->count(),
            'report' => $admin->mayAccess('orders') ? app(\App\Services\Analytics\SalesReport::class)->build(30) : null,
            'todos' => $this->todos($admin, $settings),
            'recentOrders' => $admin->mayAccess('orders') ? \App\Models\Order::query()->latest('id')->limit(6)->get() : collect(),
        ]);
    }

    /** "Things to do": counts that need attention, each linking to the right list. */
    private function todos(\App\Models\Admin $admin, SettingsService $settings): array
    {
        $todos = [];

        if ($admin->mayAccess('orders')) {
            $fulfil = \App\Models\Order::query()->where('status', 'open')->where('fulfillment_status', 'unfulfilled')
                ->where(fn ($q) => $q->where('payment_method', 'cod')->orWhere('payment_status', 'paid'))->count();
            $unpaidCards = \App\Models\Order::query()->where('status', 'open')->where('payment_method', '!=', 'cod')->where('payment_status', 'pending')->count();
            $returns = \App\Models\ReturnRequest::query()->where('status', 'requested')->count();

            $todos[] = ['count' => $fulfil, 'key' => 'fulfil', 'icon' => 'package-check', 'url' => route('admin.orders.index', ['tab' => 'unfulfilled'])];
            $todos[] = ['count' => $unpaidCards, 'key' => 'payments', 'icon' => 'credit-card', 'url' => route('admin.orders.index', ['payment' => 'pending', 'method' => 'card'])];
            $todos[] = ['count' => $returns, 'key' => 'returns', 'icon' => 'undo-2', 'url' => route('admin.returns.index', ['status' => 'requested'])];
        }

        if ($admin->mayAccess('reviews')) {
            $todos[] = ['count' => \App\Models\ProductReview::query()->where('status', 'pending')->count(), 'key' => 'reviews', 'icon' => 'star', 'url' => route('admin.reviews.index')];
        }

        if ($admin->mayAccess('inventory')) {
            $threshold = (int) $settings->get('inventory.low_stock_threshold', 5);
            $low = \App\Models\ProductVariant::query()->where('is_active', true)->where('track_inventory', true)
                ->where('stock_quantity', '<=', $threshold)->whereHas('product', fn ($p) => $p->where('status', 'active'))->count();
            $todos[] = ['count' => $low, 'key' => 'stock', 'icon' => 'triangle-alert', 'url' => route('admin.inventory.index', ['stock' => 'low'])];
        }

        return array_values(array_filter($todos, fn ($t) => $t['count'] > 0));
    }
}
