<?php

namespace App\Services\Demo;

use Illuminate\Support\Carbon;

/**
 * The shape of a demo year for store:demo-history: busier seasons, weekends and evenings, growth
 * over the year, and the small random helpers it draws with (mt_rand, so a fixed seed gives the
 * same history every run).
 */
class DemoYear
{
    /** Seasons: Ramadan & Eid (Feb–Mar), back to school (late Aug–Sep), White Friday (late Nov), DSF (Dec–Jan). */
    public static function season(Carbon $day): float
    {
        $md = (int) $day->format('md');

        return match (true) {
            $md >= 1121 && $md <= 1202 => 2.4,    // White Friday / Cyber Monday
            $md >= 1215 || $md <= 115 => 1.5,     // Dubai Shopping Festival, year end
            $md >= 218 && $md <= 331 => 1.35,     // Ramadan & Eid
            $md >= 820 && $md <= 920 => 1.4,      // back to school / university
            $md >= 601 && $md <= 731 => 0.8,      // summer travel
            default => 1.0,
        };
    }

    /** UAE weekend (Saturday, Sunday) and Friday evenings are busier. */
    public static function weekday(Carbon $day): float
    {
        return [0 => 1.25, 1 => 0.9, 2 => 0.9, 3 => 0.95, 4 => 1.0, 5 => 1.15, 6 => 1.3][$day->dayOfWeek];
    }

    /** The shop grows: about 60% busier at the end of the year than at the start. */
    public static function growth(Carbon $day, Carbon $start, Carbon $end): float
    {
        return 0.8 + 0.5 * ($start->diffInDays($day) / max(1, $start->diffInDays($end)));
    }

    /** Most orders in the evening. */
    public static function hour(): int
    {
        return (int) self::pick([9 => 3, 10 => 4, 11 => 5, 12 => 6, 13 => 6, 14 => 5, 15 => 5, 16 => 6, 17 => 7, 18 => 8, 19 => 9, 20 => 10, 21 => 10, 22 => 8, 23 => 5, 0 => 3]);
    }

    public static function poisson(float $mean): int
    {
        $limit = exp(-$mean);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= mt_rand() / mt_getrandmax();
        } while ($p > $limit && $k < 200);

        return $k - 1;
    }

    /** A key from [key => weight]. */
    public static function pick(array $weights): string|int
    {
        $r = mt_rand(1, array_sum($weights));
        foreach ($weights as $key => $weight) {
            if (($r -= $weight) <= 0) {
                return $key;
            }
        }

        return array_key_first($weights);
    }

    public static function weighted(array $weights, float $total): int
    {
        $r = mt_rand() / mt_getrandmax() * $total;
        foreach ($weights as $i => $w) {
            if (($r -= $w) <= 0) {
                return $i;
            }
        }

        return array_key_last($weights);
    }
}
