<?php

namespace App\Console\Commands;

use App\Models\RewardPoint;
use App\Models\User;
use App\Services\Rewards\RewardsService;
use Illuminate\Console\Command;

/**
 * Glow points housekeeping, run daily by the scheduler: birthday bonuses, and points that
 * expire after the set months without an order (Customers → Glow rewards).
 */
class RewardsDaily extends Command
{
    protected $signature = 'store:rewards';

    protected $description = 'Give birthday points and expire unused Glow points';

    public function handle(RewardsService $rewards): int
    {
        if (! $rewards->enabled()) {
            $this->info('Glow rewards are switched off.');

            return self::SUCCESS;
        }

        $birthdays = 0;
        $note = 'birthday:'.now()->year;
        User::query()->whereNotNull('birthday')->where('is_active', true)
            ->whereMonth('birthday', now()->month)->whereDay('birthday', now()->day)
            ->whereDoesntHave('rewardPoints', fn ($q) => $q->where('note', $note))
            ->each(function (User $user) use ($rewards, $note, &$birthdays) {
                $birthdays += $rewards->bonus($user, 'birthday', $note) > 0 ? 1 : 0;
            });

        $expired = 0;
        $months = (int) $rewards->setting('expire_months');
        if ($months > 0) {
            $since = now()->subMonths($months);
            User::query()->whereHas('rewardPoints')
                ->whereDoesntHave('orders', fn ($q) => $q->where('placed_at', '>=', $since))
                ->each(function (User $user) use ($rewards, &$expired) {
                    $balance = $rewards->balance($user);
                    if ($balance > 0) {
                        RewardPoint::create(['user_id' => $user->id, 'points' => -$balance, 'type' => 'expired', 'note' => 'expired']);
                        $expired++;
                    }
                });
        }

        $this->info("Birthday points: {$birthdays}. Balances expired: {$expired}.");

        return self::SUCCESS;
    }
}
