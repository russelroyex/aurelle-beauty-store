<?php

namespace App\Services\Shipping;

use App\Services\Settings\SettingsService;
use App\Support\Money;

/**
 * Delivery at fixed prices (Admin → Settings → Shipping).
 *
 * With rows in "Flat rates by country" (setting shipping.country_rates), the customer's country
 * picks its row — or the "*" row for the rest of the world: a Standard price with an optional
 * free-over amount, and an optional Express price. Without rows, the single Standard rate and
 * the free-delivery threshold apply everywhere, as before.
 */
class FlatRateCarrier implements ShippingCarrier
{
    public function __construct(private SettingsService $settings) {}

    public function isEnabled(): bool
    {
        return $this->settings->bool('shipping.flat_enabled', true);
    }

    public function rates(Money $subtotal, string $emirate, int $weightGrams): array
    {
        return $this->ratesFor($subtotal, 'AE');
    }

    /** @return list<ShippingRate> */
    public function ratesFor(Money $subtotal, string $country): array
    {
        $row = $this->row($country);
        if ($row === null) {
            return [$this->single($subtotal)];
        }
        if ($row === []) {
            return [];   // the table has rows, but none for this country and no "rest of the world"
        }

        $currency = $subtotal->currency;
        $standard = Money::of((string) ($row['standard'] ?? '0'), $currency);
        $free = (string) ($row['free_over'] ?? '');
        if ($free !== '' && ! Money::of($free, $currency)->isGreaterThan($subtotal)) {
            $standard = Money::zero($currency);
        }
        $rates = [new ShippingRate('standard', $this->name('flat_name', 'Standard delivery'), $standard, array_filter((array) ($row['standard_note'] ?? [])) ?: null)];

        if (($row['express'] ?? '') !== '' && $row['express'] !== null) {
            $rates[] = new ShippingRate('express', $this->name('express_name', 'Express'), Money::of((string) $row['express'], $currency), array_filter((array) ($row['express_note'] ?? [])) ?: null);
        }

        return $rates;
    }

    /**
     * The table row for a country: null when the table is empty (single rate), [] when the
     * table has no row for it and no "*" row.
     */
    public function row(string $country): ?array
    {
        $rows = collect((array) $this->settings->get('shipping.country_rates', []))->filter(fn ($r) => is_array($r) && filled($r['country'] ?? null));
        if ($rows->isEmpty()) {
            return null;
        }

        return $rows->firstWhere('country', strtoupper($country)) ?? $rows->firstWhere('country', '*') ?? [];
    }

    /** Live carriers ticked for a country's row (["ups", "aramex"]); all of them without a table. */
    public function carriersFor(string $country): ?array
    {
        $row = $this->row($country);

        return $row === null ? null : array_values((array) ($row['carriers'] ?? []));
    }

    private function single(Money $subtotal): ShippingRate
    {
        $currency = $subtotal->currency;
        $price = Money::of((string) $this->settings->get('shipping.flat_rate', '0.00'), $currency);
        $threshold = $this->settings->get('shipping.free_threshold');

        if ($this->settings->bool('shipping.free_enabled') && $threshold !== null && $threshold !== ''
            && ! Money::of((string) $threshold, $currency)->isGreaterThan($subtotal)) {
            $price = Money::zero($currency);
        }

        return new ShippingRate('standard', $this->name('flat_name', 'Standard delivery'), $price, array_filter((array) $this->settings->get('shipping.flat_description', [])) ?: null);
    }

    private function name(string $key, string $fallback): array
    {
        return array_filter((array) $this->settings->get('shipping.'.$key, [])) ?: ['en' => $fallback];
    }
}
