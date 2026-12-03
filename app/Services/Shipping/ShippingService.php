<?php

namespace App\Services\Shipping;

use App\Support\Money;

class ShippingService
{
    /** @return list<ShippingCarrier> */
    public function carriers(): array
    {
        return [app(FlatRateCarrier::class), app(AramexCarrier::class), app(UpsCarrier::class)];
    }

    /**
     * @param  array  $address  the delivery address as typed (country, region, city, postcode): UPS needs it
     * @return array<string, ShippingRate> keyed by code
     */
    public function rates(Money $subtotal, string $emirate, int $weightGrams = 0, string $country = 'AE', array $address = []): array
    {
        $country = strtoupper($country);
        $flat = app(FlatRateCarrier::class);
        // Settings → Shipping → Flat rates by country: which live carriers this country gets.
        $carriers = $flat->carriersFor($country);
        $rates = [];

        foreach ($this->carriers() as $carrier) {
            if (! $carrier->isEnabled()) {
                continue;
            }
            $found = match (true) {
                $carrier instanceof FlatRateCarrier => $carrier->ratesFor($subtotal, $country),
                // Aramex quotes within the UAE only.
                $carrier instanceof AramexCarrier => $country === 'AE' && ($carriers === null || in_array('aramex', $carriers, true)) ? $carrier->rates($subtotal, $emirate, $weightGrams) : [],
                $carrier instanceof UpsCarrier => $carriers === null || in_array('ups', $carriers, true) ? $carrier->ratesTo($subtotal, ['country' => $country] + $address, $weightGrams) : [],
                default => $carrier->rates($subtotal, $emirate, $weightGrams),
            };
            foreach ($found as $rate) {
                $rates[$rate->code] = $rate;
            }
        }

        return $rates;
    }
}
