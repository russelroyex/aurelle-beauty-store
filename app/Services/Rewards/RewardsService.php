<?php

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\RewardPoint;
use App\Models\User;
use App\Services\Settings\SettingsService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Glow points (Customers → Glow rewards). Customers earn points on paid orders and spend them
 * at checkout in steps ("500 points = $10 off"). Earned points become usable after the return
 * window. Every change is one RewardPoint row; the balance is their sum.
 *
 * Settings group "rewards": see self::DEFAULTS.
 */
class RewardsService
{
    public const DEFAULTS = [
        'enabled' => true,
        'name' => ['en' => 'Glow points', 'ar' => 'نقاط التوهّج'],
        'per_unit' => '1',            // points per 1 of the base currency, before the tier's rate
        'release_days' => 14,         // earned points become usable after this many days
        'step_points' => 500,         // spent in steps of …
        'step_value' => '10.00',      // … worth this much (base currency)
        'max_percent' => 50,          // never more than this share of the items
        'expire_months' => 12,        // 0 = never; else unused points go after this long without an order
        'signup_bonus' => 100,
        'review_bonus' => 50,
        'birthday_bonus' => 200,
        'tiers' => [
            ['name' => ['en' => 'Rose', 'ar' => 'روز'], 'min' => 0, 'rate' => '1', 'perk' => ['en' => '', 'ar' => '']],
            ['name' => ['en' => 'Gold', 'ar' => 'ذهبي'], 'min' => 1000, 'rate' => '1.25', 'perk' => ['en' => 'Free express shipping', 'ar' => 'شحن سريع مجاني']],
            ['name' => ['en' => 'Platinum', 'ar' => 'بلاتيني'], 'min' => 2000, 'rate' => '1.5', 'perk' => ['en' => 'Free express shipping · early access', 'ar' => 'شحن سريع مجاني · وصول مبكر']],
        ],
    ];

    public function __construct(private SettingsService $settings) {}

    public function setting(string $key): mixed
    {
        $value = $this->settings->get('rewards.'.$key);

        return $value === null || $value === '' ? self::DEFAULTS[$key] : $value;
    }

    public function enabled(): bool
    {
        return (bool) $this->setting('enabled');
    }

    public function name(?string $locale = null): string
    {
        $name = (array) $this->setting('name');

        return (string) (($name[$locale ?? app()->getLocale()] ?? '') ?: ($name['en'] ?? 'Points'));
    }

    /** Points the customer can spend now. */
    public function balance(User|int $user): int
    {
        return (int) RewardPoint::query()->where('user_id', $user instanceof User ? $user->id : $user)->usable()->sum('points');
    }

    /** Earned points still waiting out the return window. */
    public function pending(User $user): int
    {
        return (int) RewardPoint::query()->where('user_id', $user->id)->where('available_at', '>', now())->sum('points');
    }

    /** @return list<array{name: array, min: int, rate: string, perk: array}> lowest first */
    public function tiers(): array
    {
        return collect((array) $this->setting('tiers'))->map(fn ($t) => [
            'name' => (array) ($t['name'] ?? []), 'min' => (int) ($t['min'] ?? 0), 'rate' => (string) ($t['rate'] ?? '1'), 'perk' => (array) ($t['perk'] ?? []),
        ])->sortBy('min')->values()->all();
    }

    /** Points earned (orders and bonuses) in the last 12 months: what decides the tier. */
    public function yearPoints(User $user): int
    {
        return (int) RewardPoint::query()->where('user_id', $user->id)->whereIn('type', ['earned', 'bonus'])
            ->where('created_at', '>=', now()->subYear())->sum('points');
    }

    /**
     * The customer's tier and the next one up.
     *
     * @return array{tier: ?array, next: ?array, year: int, to_next: int, progress: int}
     */
    public function standing(User $user): array
    {
        $year = $this->yearPoints($user);
        $tiers = $this->tiers();
        $tier = collect($tiers)->filter(fn ($t) => $year >= $t['min'])->last();
        $next = collect($tiers)->first(fn ($t) => $t['min'] > $year);
        $from = $tier['min'] ?? 0;

        return [
            'tier' => $tier, 'next' => $next, 'year' => $year,
            'to_next' => $next ? $next['min'] - $year : 0,
            'progress' => $next ? (int) round(($year - $from) / max(1, $next['min'] - $from) * 100) : 100,
        ];
    }

    /** What a number of points takes off (base currency). */
    public function valueOf(int $points): Money
    {
        $steps = intdiv(max(0, $points), max(1, (int) $this->setting('step_points')));

        return Money::of((string) $this->setting('step_value'), config('store.base_currency'))->multiply($steps);
    }

    /**
     * How many of the wanted points can go on a bag whose items (after deals and the code) cost
     * $items: whole steps, within the balance and the maximum share.
     *
     * @return array{0: int, 1: Money}
     */
    public function redeemable(User|int $user, Money $items, int $wanted): array
    {
        $zero = Money::zero($items->currency);
        if (! $this->enabled() || $wanted <= 0) {
            return [0, $zero];
        }
        $step = max(1, (int) $this->setting('step_points'));
        $stepValue = Money::of((string) $this->setting('step_value'), $items->currency);
        $cap = $items->percentage((string) $this->setting('max_percent'));
        $byCap = $stepValue->minor > 0 ? intdiv($cap->minor, $stepValue->minor) : 0;
        $steps = min(intdiv(min($wanted, $this->balance($user)), $step), $byCap);

        return $steps > 0 ? [$steps * $step, $stepValue->multiply($steps)] : [0, $zero];
    }

    /** Record the points spent on an order (PlaceOrder, inside its transaction). */
    public function spend(Order $order, int $points): void
    {
        if ($points > 0 && $order->user_id) {
            RewardPoint::create(['user_id' => $order->user_id, 'order_id' => $order->id, 'points' => -$points, 'type' => 'spent', 'note' => $order->number]);
        }
    }

    /**
     * Points for a paid order: the items actually paid for (after deals, the code and points),
     * at the customer's tier rate. Usable after the return window. Given once per order.
     */
    public function earn(Order $order): int
    {
        if (! $this->enabled() || ! $order->user_id || RewardPoint::query()->where('order_id', $order->id)->where('type', 'earned')->exists()) {
            return 0;
        }
        $user = User::query()->find($order->user_id);
        if (! $user) {
            return 0;
        }
        $paid = $order->subtotal->subtract($order->discount_total)->subtract($order->promotion_total)->subtract($order->points_total);
        $rate = (float) ($this->standing($user)['tier']['rate'] ?? 1) * (float) $this->setting('per_unit');
        $points = (int) floor(max(0, (float) $paid->toDecimal()) * $rate);

        if ($points > 0) {
            RewardPoint::create(['user_id' => $user->id, 'order_id' => $order->id, 'points' => $points, 'type' => 'earned', 'note' => $order->number,
                'available_at' => now()->addDays((int) $this->setting('release_days'))]);
        }

        return $points;
    }

    /**
     * A cancelled or fully refunded order: the points it earned are taken back and the points
     * spent on it are given back. Safe to call more than once.
     */
    public function reverse(Order $order): void
    {
        if (! $order->user_id || RewardPoint::query()->where('order_id', $order->id)->where('type', 'returned')->exists()) {
            return;
        }
        DB::transaction(function () use ($order) {
            $earned = (int) RewardPoint::query()->where('order_id', $order->id)->where('type', 'earned')->sum('points');
            $spent = -(int) RewardPoint::query()->where('order_id', $order->id)->where('type', 'spent')->sum('points');
            if ($earned > 0) {
                RewardPoint::create(['user_id' => $order->user_id, 'order_id' => $order->id, 'points' => -$earned, 'type' => 'adjusted', 'note' => $order->number]);
            }
            if ($spent > 0 || $earned > 0) {
                RewardPoint::create(['user_id' => $order->user_id, 'order_id' => $order->id, 'points' => $spent, 'type' => 'returned', 'note' => $order->number]);
            }
        });
    }

    /** A one-off bonus (signup, review, birthday). Returns the points given. */
    public function bonus(User $user, string $kind, ?string $note = null): int
    {
        $points = (int) $this->setting($kind.'_bonus');
        if (! $this->enabled() || $points <= 0) {
            return 0;
        }
        RewardPoint::create(['user_id' => $user->id, 'points' => $points, 'type' => 'bonus', 'note' => $note ?? $kind]);

        return $points;
    }

    /** Points for a review, once, when it is approved and written by a signed-in customer. */
    public function reviewApproved(\App\Models\ProductReview $review): void
    {
        if ($review->status !== 'approved' || ! $review->user_id || ! $this->enabled()) {
            return;
        }
        $note = 'review:'.$review->id;
        if (! RewardPoint::query()->where('user_id', $review->user_id)->where('note', $note)->exists() && ($user = User::query()->find($review->user_id))) {
            $this->bonus($user, 'review', $note);
        }
    }

    /** An adjustment by an admin (Customers → a customer → Glow points). */
    public function adjust(User $user, int $points, string $note, ?int $adminId): void
    {
        if ($points !== 0) {
            RewardPoint::create(['user_id' => $user->id, 'admin_id' => $adminId, 'points' => $points, 'type' => 'adjusted', 'note' => mb_substr($note, 0, 190)]);
        }
    }
}
