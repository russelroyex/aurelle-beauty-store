<?php

namespace App\Http\Controllers\Admin\Insights;

use App\Http\Controllers\Admin\AdminController;
use App\Support\Search;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends AdminController
{
    public const SORTS = ['newest', 'spent', 'orders', 'recent'];

    public const SEGMENTS = ['all', 'returning', 'new', 'blocked'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'segment' => ['nullable', Rule::in(self::SEGMENTS)],
            'emirate' => ['nullable', Rule::in(config('store.emirates'))],
            'country' => ['nullable', 'string', 'size:2'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ]);
        $sales = fn ($q) => $q->countsAsSale();

        $customers = User::query()
            ->withCount(['orders as sales_count' => $sales])
            ->withSum(['orders as spent' => $sales], 'grand_total')
            ->withMax(['orders as last_order_at' => $sales], 'placed_at')
            ->with(['addresses' => fn ($q) => $q->where('is_default', true)])
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.mb_strtolower($term).'%';
                $digits = ltrim(preg_replace('/\D/', '', $term), '0');
                $q->where(fn ($w) => Search::like($w, 'name', $term)->orWhereRaw('lower(email) like ?', [$like])
                    ->when(strlen($digits) >= 5, fn ($p) => $p->orWhere('phone', 'like', '%'.$digits.'%')));
            })
            ->when($filters['segment'] ?? null, fn (Builder $q, string $segment) => match ($segment) {
                'returning' => $q->has('orders', '>=', 2),
                'new' => $q->where('created_at', '>=', now()->subDays(30)),
                'blocked' => $q->where('is_active', false),
                default => $q,
            })
            ->when($filters['emirate'] ?? null, fn (Builder $q, string $emirate) => $q->whereHas('addresses', fn ($a) => $a->where('emirate', $emirate)))
            ->when($filters['country'] ?? null, fn (Builder $q, string $country) => $q->whereHas('addresses', fn ($a) => $a->where('country', strtoupper($country))))
            ->tap(fn (Builder $q) => match ($filters['sort'] ?? 'newest') {
                'spent' => $q->orderByDesc('spent'),
                'orders' => $q->orderByDesc('sales_count'),
                'recent' => $q->orderByDesc('last_order_at'),
                default => $q->latest('id'),
            })
            ->paginate(50)
            ->withQueryString();

        return view('admin.insights.customers.index', ['customers' => $customers, 'filters' => $filters, 'total' => User::count()]);
    }

    public function show(User $customer): View
    {
        $sales = $customer->orders()->countsAsSale();

        return view('admin.insights.customers.show', [
            'customer' => $customer->load('addresses'),
            'orders' => $customer->orders()->withCount('items')->limit(25)->get(),
            'spent' => (float) (clone $sales)->sum('grand_total'),
            'salesCount' => (clone $sales)->count(),
            'wishlistCount' => $customer->wishlistItems()->count(),
            'reviewCount' => \App\Models\ProductReview::query()->where('user_id', $customer->id)->count(),
            'marketing' => $customer->orders()->where('marketing_opt_in', true)->exists(),
            'lastOrder' => $customer->orders()->with('items')->latest('id')->first(),
            'firstOrderAt' => $customer->orders()->min('placed_at'),
        ]);
    }

    /** Private staff notes about the customer. */
    public function note(Request $request, User $customer): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:2000']]);
        $customer->forceFill(['admin_note' => $data['admin_note'] ?? null])->save();

        return back()->with('success', __('admin.customers.note_saved'));
    }

    /** Block or unblock sign-in. Blocking also signs the customer out everywhere. */
    public function toggle(User $customer): RedirectResponse
    {
        $customer->forceFill(['is_active' => ! $customer->is_active])->save();

        if (! $customer->is_active && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $customer->id)->delete();
        }

        return back()->with('success', __($customer->is_active ? 'admin.customers.unblocked' : 'admin.customers.blocked'));
    }
}
