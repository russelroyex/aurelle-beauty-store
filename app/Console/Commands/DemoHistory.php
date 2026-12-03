<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\Demo\DemoYear;
use App\Support\Tokens;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A year of believable shop history for demos and screenshots: customers, orders with their
 * payments, shipments, refunds and timelines, returns, newsletter subscribers, review dates,
 * the conversion funnel and missed searches. Reports, the dashboard and customer pages then
 * look like a shop that has been trading for a year.
 *
 * Orders follow a weekly rhythm (busier at the weekend), seasons (Ramadan, back to school,
 * White Friday, Dubai Shopping Festival) and growth over the year; the last week's orders are
 * still being fulfilled. Prices, discounts, delivery, VAT and payment methods follow the store's
 * own settings. The same run always produces the same data (fixed random seed).
 *
 *   php artisan store:demo-history            # adds a year, ending yesterday
 *   php artisan store:demo-history --days=180 # a shorter history
 *
 * Refuses when the shop already has any order: made-up orders never go in beside real ones.
 * On a public demo (DEMO_MODE=true) --force lifts that, for rebuilding the demo's history.
 * Settings → Demo data → Import runs it (without --force) for a store with no orders.
 */
class DemoHistory extends Command
{
    protected $signature = 'store:demo-history {--days=365 : How many days of history, ending yesterday} {--force : On a public demo (DEMO_MODE=true) only: run even though the demo has orders}';

    protected $description = 'Fill the shop with a year of demo history (customers, orders, refunds, subscribers, analytics)';

    private const FIRST_NAMES = ['Omar', 'Aisha', 'Mohammed', 'Fatima', 'Ahmed', 'Mariam', 'Khalid', 'Noura', 'Yousef', 'Layla', 'Hamdan', 'Sara', 'Rashid', 'Huda', 'Saeed', 'Amna', 'Ali', 'Reem', 'Faisal', 'Dana', 'James', 'Emily', 'Ravi', 'Priya', 'Arjun', 'Sophie', 'Daniel', 'Anna', 'Lucas', 'Maria', 'Hassan', 'Zainab', 'Ibrahim', 'Salma', 'Karim', 'Nadia', 'Tariq', 'Hind', 'Sami', 'Rania'];

    private const LAST_NAMES = ['Al Mansoori', 'Al Hashimi', 'Khan', 'Rahman', 'Al Suwaidi', 'Haddad', 'Al Marzouqi', 'Nair', 'Sharma', 'Smith', 'Fernandes', 'Al Ketbi', 'Saleh', 'Qureshi', 'Al Nuaimi', 'Menon', 'Johnson', 'Iyer', 'Al Dhaheri', 'Farouk', 'Mathew', 'Al Shamsi', 'Pereira', 'Hussain'];

    private const EMIRATES = ['dubai' => 46, 'abu_dhabi' => 22, 'sharjah' => 16, 'ajman' => 6, 'ras_al_khaimah' => 5, 'fujairah' => 3, 'umm_al_quwain' => 2];

    private const CITIES = ['dubai' => ['Business Bay', 'Dubai Marina', 'JLT', 'Al Barsha', 'Deira', 'Jumeirah', 'Mirdif', 'Downtown'], 'abu_dhabi' => ['Al Reem Island', 'Khalifa City', 'Al Raha', 'Mussafah'], 'sharjah' => ['Al Nahda', 'Al Majaz', 'Muwaileh'], 'ajman' => ['Al Nuaimiya', 'Al Rashidiya'], 'ras_al_khaimah' => ['Al Hamra', 'Al Nakheel'], 'fujairah' => ['Fujairah City'], 'umm_al_quwain' => ['Al Salamah']];

    private const MISSED_SEARCHES = ['tretinoin', 'hair dye', 'nail polish', 'false lashes', 'tinted sunscreen spf 30', 'beard oil', 'dry shampoo', 'eyebrow pencil', 'retinal', 'bakuchiol', 'lip liner', 'self tan'];

    private string $courier = 'Aramex';   // named on shipped orders: UPS when only UPS is switched on

    public function handle(): int
    {
        $this->courier = settings()->bool('shipping.ups_enabled') && ! settings()->bool('shipping.aramex_enabled') ? 'UPS' : 'Aramex';
        if (Order::query()->exists() && ! ($this->option('force') && config('store.demo'))) {
            $this->components->error('The shop already has orders. Demo history is only added to a shop without orders.');

            return self::FAILURE;
        }
        $variants = ProductVariant::query()->with(['product:id,name,status', 'optionValues'])->get()
            ->filter(fn ($v) => $v->product && $v->product->status->value === 'active' && $v->price->minor > 0)->values();
        if ($variants->isEmpty()) {
            $this->components->error('No active products. Seed the catalogue first (php artisan db:seed).');

            return self::FAILURE;
        }

        mt_srand(2026);
        $days = max(30, (int) $this->option('days'));
        $end = now()->subDay()->endOfDay();
        $start = $end->copy()->subDays($days - 1)->startOfDay();

        $this->components->task('Customers', fn () => $this->customers($start, $end));
        $this->components->task('Orders, payments, shipments, refunds', fn () => $this->orders($variants, $start, $end));
        $this->components->task('Product and review dates', fn () => $this->catalogueDates($start));
        $this->components->task('Newsletter subscribers', fn () => $this->subscribers($start, $end));
        $this->components->task('Conversion funnel and missed searches', fn () => $this->analytics($start, $end));

        $this->components->info(sprintf('Added %d days of history: %d orders, %d customers.', $days, Order::query()->count(), DB::table('users')->count()));

        return self::SUCCESS;
    }

    /** About 2 new customers a day, more in busy seasons. */
    private function customers(Carbon $start, Carbon $end): bool
    {
        $password = Hash::make(Str::random(32));   // demo customers cannot sign in
        $rows = [];
        $n = 0;
        for ($day = $start->copy(); $day <= $end; $day->addDay()) {
            $count = DemoYear::poisson(1.6 * DemoYear::season($day) * DemoYear::growth($day, $start, $end));
            for ($i = 0; $i < $count; $i++) {
                $first = self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)];
                $last = self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)];
                $at = $day->copy()->setTime(mt_rand(8, 23), mt_rand(0, 59));
                $rows[] = ['name' => "{$first} {$last}", 'email' => Str::slug($first.'.'.$last).'.'.(++$n).'@example.com', 'phone' => '+9715'.mt_rand(0, 8).mt_rand(1000000, 9999999),
                    'locale' => mt_rand(1, 100) <= 30 ? 'ar' : 'en', 'is_active' => true, 'email_verified_at' => $at, 'password' => $password,
                    'last_login_at' => $at->copy()->addDays(mt_rand(0, 60))->min(now()), 'created_at' => $at, 'updated_at' => $at];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        return true;
    }

    private function orders($variants, Carbon $start, Carbon $end): bool
    {
        $customers = DB::table('users')->where('email', 'like', '%@example.com')->get(['id', 'name', 'email', 'phone', 'locale', 'created_at'])->all();
        $prefix = (string) config('store.order_number_prefix', '#');
        $freeFrom = (int) round((float) settings()->get('shipping.free_threshold', 50) * 100);
        $flat = (int) round((float) settings()->get('shipping.flat_rate', 4) * 100);
        $codFee = (int) round((float) settings()->get('payments.cod_fee', 0) * 100);
        $currency = strtoupper((string) config('store.base_currency', 'USD'));
        $discount = DB::table('discounts')->orderBy('id')->first();

        // Cheap items sell more often than gaming PCs.
        $weights = $variants->map(fn ($v) => 1 / sqrt(max(1, $v->price->minor / 100)))->all();
        $totalWeight = array_sum($weights);

        $id = 0;
        for ($day = $start->copy(); $day <= $end; $day->addDay()) {
            $count = DemoYear::poisson(4.2 * DemoYear::season($day) * DemoYear::weekday($day) * DemoYear::growth($day, $start, $end));
            for ($i = 0; $i < $count; $i++) {
                $placed = $day->copy()->setTime(DemoYear::hour(), mt_rand(0, 59), mt_rand(0, 59));
                $customer = mt_rand(1, 100) <= 72 && $customers ? $customers[mt_rand(0, count($customers) - 1)] : null;
                if ($customer && Carbon::parse($customer->created_at)->gt($placed)) {
                    $customer = null;   // they had not joined yet: a guest order
                }
                $this->order(++$id, $placed, $customer, $variants, $weights, $totalWeight, compact('prefix', 'freeFrom', 'flat', 'codFee', 'currency', 'discount'));
            }
        }

        return true;
    }

    /** Amounts are worked out in cents and stored as decimals (the shop's money columns). */
    private static function money(?int $minor): ?string
    {
        return $minor === null ? null : number_format($minor / 100, 2, '.', '');
    }

    private function order(int $seq, Carbon $placed, ?object $customer, $variants, array $weights, float $totalWeight, array $shop): void
    {
        $m = fn (?int $minor) => self::money($minor);
        // 1–3 lines, mostly one; quantities mostly 1.
        $lines = [];
        foreach (range(1, DemoYear::pick([1 => 70, 2 => 22, 3 => 8])) as $_) {
            $v = $variants[DemoYear::weighted($weights, $totalWeight)];
            $lines[$v->id] ??= ['variant' => $v, 'qty' => 0];
            $lines[$v->id]['qty'] += mt_rand(1, 100) <= 88 ? 1 : 2;
        }
        $subtotal = array_sum(array_map(fn ($l) => $l['variant']->price->minor * $l['qty'], $lines));
        $method = DemoYear::pick(['stripe' => 55, 'cod' => 30, 'tabby' => 15]);
        $discountTotal = ($shop['discount'] && mt_rand(1, 100) <= 9) ? min($subtotal, 1500) : 0;
        $shipping = ($subtotal - $discountTotal) >= $shop['freeFrom'] ? 0 : $shop['flat'];
        $fee = $method === 'cod' ? $shop['codFee'] : 0;
        $grand = $subtotal - $discountTotal + $shipping + $fee;
        $tax = (int) round($grand * 5 / 105);   // prices include 5% VAT

        // What happened to it: recent orders are still in progress.
        $age = $placed->diffInDays(now());
        $outcome = $age <= 2 ? 'new' : ($age <= 6 ? 'shipped' : DemoYear::pick(['delivered' => 88, 'cancelled' => 5, 'refunded' => 4, 'partial' => 3]));
        $paidAt = $method === 'cod' ? ($outcome === 'new' || $outcome === 'shipped' ? null : $placed->copy()->addDays(mt_rand(1, 3))) : $placed->copy()->addMinutes(mt_rand(1, 5));
        $shippedAt = in_array($outcome, ['shipped', 'delivered', 'refunded', 'partial'], true) ? $placed->copy()->addHours(mt_rand(6, 30)) : null;
        $deliveredAt = in_array($outcome, ['delivered', 'refunded', 'partial'], true) ? $shippedAt->copy()->addHours(mt_rand(12, 60)) : null;
        $refunded = match ($outcome) { 'refunded' => $grand, 'partial' => (int) round($grand * mt_rand(20, 50) / 100), default => 0 };
        $emirate = DemoYear::pick(self::EMIRATES);
        $name = $customer->name ?? self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)].' '.self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)];
        $email = $customer->email ?? 'guest'.$seq.'@example.com';

        $orderId = DB::table('orders')->insertGetId([
            'number' => $shop['prefix'].(1000 + $seq), 'access_token' => Str::random(48), 'user_id' => $customer->id ?? null,
            'status' => match ($outcome) { 'cancelled' => 'cancelled', 'new', 'shipped' => 'open', default => 'completed' },
            'payment_status' => match (true) { $outcome === 'cancelled' => 'voided', $outcome === 'refunded' => 'refunded', $outcome === 'partial' => 'partially_refunded', $paidAt !== null => 'paid', default => 'pending' },
            'fulfillment_status' => $deliveredAt ? 'delivered' : ($shippedAt ? 'shipped' : 'unfulfilled'),
            'email' => $email, 'phone' => $customer->phone ?? '+9715'.mt_rand(10000000, 89999999), 'locale' => $customer->locale ?? 'en',
            'marketing_opt_in' => mt_rand(1, 100) <= 40, 'ship_name' => $name, 'ship_phone' => $customer->phone ?? '+97150'.mt_rand(1000000, 9999999),
            'ship_country' => 'AE', 'ship_region' => null, 'ship_emirate' => $emirate, 'ship_city' => self::CITIES[$emirate][mt_rand(0, count(self::CITIES[$emirate]) - 1)],
            'ship_address_line' => 'Building '.mt_rand(1, 220).', Street '.mt_rand(1, 60), 'ship_building' => 'Apt '.mt_rand(101, 2408),
            'currency' => $shop['currency'], 'subtotal' => $m($subtotal), 'shipping_total' => $m($shipping), 'payment_fee' => $m($fee), 'discount_total' => $m($discountTotal),
            'promotion_total' => $m(0), 'tax_total' => $m($tax), 'grand_total' => $m($grand), 'refunded_total' => $m($refunded), 'prices_include_tax' => true, 'tax_rate' => 5, 'tax_label' => 'VAT',
            'display_currency' => mt_rand(1, 100) <= 35 ? 'AED' : $shop['currency'], 'display_rate' => 1,
            'shipping_method' => 'flat', 'shipping_method_name' => json_encode(['en' => 'Standard delivery', 'ar' => 'التوصيل العادي'], JSON_UNESCAPED_UNICODE), 'payment_method' => $method,
            'carrier' => $shippedAt ? $this->courier : null, 'tracking_number' => $shippedAt ? 'TRK'.mt_rand(10000000, 99999999) : null,
            'discount_code' => $discountTotal ? $shop['discount']->code : null,
            'placed_at' => $placed, 'paid_at' => $paidAt, 'shipped_at' => $shippedAt, 'delivered_at' => $deliveredAt,
            'cancelled_at' => $outcome === 'cancelled' ? $placed->copy()->addHours(mt_rand(1, 20)) : null,
            'created_at' => $placed, 'updated_at' => $deliveredAt ?? $shippedAt ?? $placed,
        ]);

        $itemIds = [];
        foreach ($lines as $l) {
            $v = $l['variant'];
            $itemIds[] = DB::table('order_items')->insertGetId([
                'order_id' => $orderId, 'product_id' => $v->product_id, 'product_variant_id' => $v->id,
                'name' => json_encode($v->product->getTranslations('name'), JSON_UNESCAPED_UNICODE), 'variant_title' => ($t = array_filter(['en' => $v->title('en'), 'ar' => $v->title('ar')])) ? json_encode($t, JSON_UNESCAPED_UNICODE) : null, 'sku' => $v->sku,
                'unit_price' => $m($v->price->minor), 'compare_at_price' => $m($v->compare_at_price?->minor), 'quantity' => $l['qty'], 'line_total' => $m($v->price->minor * $l['qty']),
                'created_at' => $placed, 'updated_at' => $placed,
            ]);
        }

        $events = [['placed', 'Order placed', $placed]];
        if ($paidAt) {
            DB::table('payments')->insert(['order_id' => $orderId, 'gateway' => $method, 'status' => $refunded >= $grand ? 'refunded' : 'paid', 'amount' => $m($grand), 'currency' => $shop['currency'],
                'reference' => strtoupper(Str::random(14)), 'data' => null, 'created_at' => $paidAt, 'updated_at' => $paidAt]);
            $events[] = ['paid', 'Payment received', $paidAt];
        }
        if ($shippedAt) {
            $fid = DB::table('fulfillments')->insertGetId(['order_id' => $orderId, 'sequence' => 1, 'carrier' => $this->courier, 'tracking_number' => 'TRK'.mt_rand(10000000, 99999999),
                'delivered_at' => $deliveredAt, 'admin_id' => null, 'created_at' => $shippedAt, 'updated_at' => $deliveredAt ?? $shippedAt]);
            foreach ($itemIds as $k => $itemId) {
                DB::table('fulfillment_items')->insert(['fulfillment_id' => $fid, 'order_item_id' => $itemId, 'quantity' => array_values($lines)[$k]['qty']]);
            }
            $events[] = ['fulfilled', 'Shipped with '.$this->courier, $shippedAt];
        }
        if ($deliveredAt) {
            $events[] = ['delivered', 'Delivered', $deliveredAt];
        }
        if ($refunded) {
            $at = $deliveredAt->copy()->addDays(mt_rand(2, 10));
            DB::table('refunds')->insert(['order_id' => $orderId, 'amount' => $m($refunded), 'shipping_amount' => $m(0), 'reason' => $outcome === 'refunded' ? 'Returned within 14 days' : 'Partial refund — accessory missing',
                'gateway_reference' => 're_'.Str::random(14), 'admin_id' => null, 'created_at' => $at, 'updated_at' => $at]);
            if ($outcome === 'refunded') {
                DB::table('return_requests')->insert(['number' => 'R'.(1000 + $seq), 'order_id' => $orderId, 'status' => 'completed', 'resolution' => 'refund',
                    'reason' => 'changed_mind', 'customer_note' => 'Changed my mind', 'admin_note' => null, 'restocked' => true, 'created_at' => $at->copy()->subDay(), 'updated_at' => $at]);
            }
            $events[] = ['refunded', 'Refunded', $at];
        }
        if ($outcome === 'cancelled') {
            $events[] = ['cancelled', 'Cancelled at the customer\'s request', $placed->copy()->addHours(mt_rand(1, 20))];
        }
        DB::table('order_events')->insert(array_map(fn ($e) => ['order_id' => $orderId, 'type' => $e[0], 'message' => $e[1], 'admin_id' => null, 'created_at' => $e[2]], $events));
        if ($discountTotal) {
            DB::table('discount_usages')->insert(['discount_id' => $shop['discount']->id, 'order_id' => $orderId, 'email' => $email, 'created_at' => $placed]);
        }
    }

    /** Products appear through the year (a few stay "new"); reviews follow the orders. */
    private function catalogueDates(Carbon $start): bool
    {
        $products = DB::table('products')->orderBy('id')->pluck('id')->all();
        $span = max(1, $start->diffInDays(now()) - 35);
        foreach ($products as $i => $productId) {
            $at = $i >= count($products) - 6
                ? now()->subDays(mt_rand(2, 20))                                 // the newest few
                : $start->copy()->addDays((int) floor($span * $i / max(1, count($products))))->setTime(10, 0);
            DB::table('products')->where('id', $productId)->update(['created_at' => $at, 'published_at' => $at]);
        }
        foreach (DB::table('product_reviews')->pluck('id') as $reviewId) {
            $at = $start->copy()->addDays(mt_rand(20, max(21, $start->diffInDays(now()) - 1)))->setTime(mt_rand(9, 22), mt_rand(0, 59));
            DB::table('product_reviews')->where('id', $reviewId)->update(['created_at' => $at, 'updated_at' => $at]);
        }

        return true;
    }

    private function subscribers(Carbon $start, Carbon $end): bool
    {
        $rows = [];
        $n = 0;
        for ($day = $start->copy(); $day <= $end; $day->addDay()) {
            foreach (range(1, DemoYear::poisson(2.4 * DemoYear::season($day))) as $_) {
                $at = $day->copy()->setTime(mt_rand(8, 23), mt_rand(0, 59));
                $rows[] = ['email' => 'subscriber'.(++$n).'@example.com', 'locale' => mt_rand(1, 100) <= 30 ? 'ar' : 'en',
                    'source' => DemoYear::pick(['footer' => 55, 'popup' => 30, 'checkout' => 15]),
                    'unsubscribed_at' => mt_rand(1, 100) <= 4 ? $at->copy()->addDays(mt_rand(5, 90))->min(now()) : null, 'created_at' => $at, 'updated_at' => $at];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('subscribers')->insertOrIgnore($chunk);
        }

        return true;
    }

    /** Daily funnel counts consistent with the paid orders, and searches that found nothing. */
    private function analytics(Carbon $start, Carbon $end): bool
    {
        $paid = DB::table('orders')->whereNotNull('paid_at')->selectRaw('date(placed_at) as day, count(*) as n')->groupBy('day')->pluck('n', 'day');
        $rows = [];
        for ($day = $start->copy(); $day <= $end; $day->addDay()) {
            $orders = (int) ($paid[$day->toDateString()] ?? 0);
            $checkout = $orders + DemoYear::poisson(max(1, $orders) * 1.4);
            $added = $checkout + DemoYear::poisson(max(2, $checkout) * 2.2);
            $viewed = $added + DemoYear::poisson(max(10, $added) * 6.5);
            foreach (['viewed' => $viewed, 'added' => $added, 'checkout' => $checkout, 'paid' => $orders] as $stage => $count) {
                $rows[] = ['day' => $day->toDateString(), 'stage' => $stage, 'count' => $count, 'created_at' => $day, 'updated_at' => $day];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('funnel_counts')->insertOrIgnore($chunk);
        }
        foreach (self::MISSED_SEARCHES as $term) {
            DB::table('search_misses')->insertOrIgnore(['term' => $term, 'count' => mt_rand(8, 140), 'last_searched_at' => now()->subDays(mt_rand(0, 20)), 'created_at' => $start, 'updated_at' => now()]);
        }

        return true;
    }
}
