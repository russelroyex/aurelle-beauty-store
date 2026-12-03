<?php

namespace App\Services\Shipping;

use App\Models\Currency;
use App\Models\Order;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * UPS live rates and shipments (UPS REST APIs with OAuth client credentials).
 *
 * Account details: Settings → Shipping and delivery → UPS account (or .env). Rates show at
 * checkout only after a successful "Test connection" and when switched on, for the countries
 * whose row ticks UPS. If UPS doesn't answer, the other delivery options still show.
 * Prices come back in the shipper's currency and are converted to the base currency at the
 * rate in Settings → Currencies.
 */
class UpsCarrier implements ShippingCarrier
{
    public const SERVICES = ['08' => 'Worldwide Expedited', '65' => 'Worldwide Saver', '07' => 'Worldwide Express', '11' => 'Standard', '54' => 'Worldwide Express Plus', '03' => 'Ground'];

    private const LIVE = 'https://onlinetools.ups.com';

    private const TEST = 'https://wwwcie.ups.com';

    public function isConfigured(): bool
    {
        return filled(config('services.ups.client_id')) && filled(config('services.ups.client_secret')) && filled(config('services.ups.account_number'));
    }

    public function isEnabled(): bool
    {
        return $this->isConfigured() && settings()->bool('shipping.ups_enabled') && filled(settings()->get('shipping.ups_tested_at'));
    }

    public function isTestMode(): bool
    {
        return settings()->get('shipping.ups_mode', 'test') !== 'live';
    }

    /** UPS needs the full address: ShippingService calls ratesTo(). */
    public function rates(Money $subtotal, string $emirate, int $weightGrams): array
    {
        return [];
    }

    /** @return list<ShippingRate> */
    public function ratesTo(Money $subtotal, array $address, int $weightGrams): array
    {
        $kg = $this->kg($weightGrams);
        $to = $this->to($address);
        $key = 'ups:'.($this->isTestMode() ? 't' : 'l').':'.md5(json_encode([$to, $kg]));

        try {
            $quotes = Cache::remember($key, 1800, fn () => $this->quote($to, $kg));
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        $wanted = (array) settings()->get('shipping.ups_services', ['08', '65']);
        $markup = (float) settings()->get('shipping.ups_markup', 0);

        return collect($quotes)->filter(fn ($q) => in_array($q['code'], $wanted, true))->map(function ($q) use ($subtotal, $markup) {
            $price = $this->toBase((float) $q['amount'] * (1 + $markup / 100), $q['currency'], $subtotal->currency);

            return new ShippingRate('ups_'.$q['code'], ['en' => 'UPS '.(self::SERVICES[$q['code']] ?? $q['code']), 'ar' => 'UPS '.(self::SERVICES[$q['code']] ?? $q['code'])], $price,
                $q['days'] ? ['en' => trans_choice('store.checkout.business_days', $q['days'], ['count' => $q['days']], 'en'), 'ar' => trans_choice('store.checkout.business_days', $q['days'], ['count' => $q['days']], 'ar')] : null);
        })->values()->all();
    }

    /**
     * Every service UPS offers for this trip: [['code' => '08', 'amount' => '120.50', 'currency' => 'AED', 'days' => 3], …].
     * Also used by "Test connection".
     */
    public function quote(array $to, float $kg): array
    {
        $response = $this->client()->post($this->base().'/api/rating/v2409/Shop', ['RateRequest' => [
            'Request' => ['RequestOption' => 'Shop', 'TransactionReference' => ['CustomerContext' => 'rates']],
            'Shipment' => [
                'Shipper' => ['Name' => $this->storeName(), 'ShipperNumber' => (string) config('services.ups.account_number'), 'Address' => $this->from()],
                'ShipFrom' => ['Name' => $this->storeName(), 'Address' => $this->from()],
                'ShipTo' => ['Name' => 'Customer', 'Address' => $to],
                'Package' => ['PackagingType' => ['Code' => '02'], 'PackageWeight' => ['UnitOfMeasurement' => ['Code' => 'KGS'], 'Weight' => number_format($kg, 1, '.', '')]],
                'DeliveryTimeInformation' => ['PackageBillType' => '03'],
            ],
        ]]);
        $this->guard($response);

        $rated = $response->json('RateResponse.RatedShipment') ?? [];
        $rated = isset($rated['Service']) ? [$rated] : $rated;   // one service comes back as an object

        return collect($rated)->map(fn ($r) => [
            'code' => (string) ($r['Service']['Code'] ?? ''),
            'amount' => (string) ($r['TotalCharges']['MonetaryValue'] ?? '0'),
            'currency' => (string) ($r['TotalCharges']['CurrencyCode'] ?? config('store.base_currency')),
            'days' => (int) ($r['GuaranteedDelivery']['BusinessDaysInTransit'] ?? 0) ?: null,
        ])->filter(fn ($r) => $r['code'] !== '')->values()->all();
    }

    /**
     * Book a shipment: returns the tracking number and the label (a GIF, base64) saved in
     * storage/app/private/labels.
     *
     * @return array{waybill: string, label_path: ?string}
     */
    public function createShipment(Order $order, float $kg, string $service = '08', ?string $note = null): array
    {
        $to = $this->to(['country' => $order->ship_country, 'region' => $order->ship_region, 'city' => $order->ship_city, 'postcode' => $order->ship_postcode, 'line' => trim($order->ship_address_line.' '.$order->ship_building)]);
        $response = $this->client()->post($this->base().'/api/shipments/v2409/ship', ['ShipmentRequest' => [
            'Request' => ['RequestOption' => 'nonvalidate', 'TransactionReference' => ['CustomerContext' => $order->number]],
            'Shipment' => [
                'Description' => mb_substr($note ?: 'Order '.$order->number, 0, 35),
                'Shipper' => ['Name' => $this->storeName(), 'ShipperNumber' => (string) config('services.ups.account_number'), 'Phone' => ['Number' => (string) settings()->get('general.store_phone')], 'Address' => $this->from()],
                'ShipTo' => ['Name' => mb_substr((string) $order->ship_name, 0, 35), 'Phone' => ['Number' => (string) ($order->ship_phone ?: $order->phone)], 'Address' => $to],
                'ShipFrom' => ['Name' => $this->storeName(), 'Address' => $this->from()],
                'PaymentInformation' => ['ShipmentCharge' => ['Type' => '01', 'BillShipper' => ['AccountNumber' => (string) config('services.ups.account_number')]]],
                'Service' => ['Code' => $service],
                'Package' => ['Packaging' => ['Code' => '02'], 'PackageWeight' => ['UnitOfMeasurement' => ['Code' => 'KGS'], 'Weight' => number_format(max(0.1, $kg), 1, '.', '')]],
            ],
            'LabelSpecification' => ['LabelImageFormat' => ['Code' => 'GIF']],
        ]]);
        $this->guard($response);

        $results = $response->json('ShipmentResponse.ShipmentResults');
        $package = $results['PackageResults'] ?? [];
        $package = isset($package['TrackingNumber']) ? $package : ($package[0] ?? []);
        $tracking = (string) ($package['TrackingNumber'] ?? $results['ShipmentIdentificationNumber'] ?? '');
        if ($tracking === '') {
            throw new RuntimeException('UPS didn’t return a tracking number.');
        }

        $path = null;
        if ($image = $package['ShippingLabel']['GraphicImage'] ?? null) {
            $path = 'labels/ups-'.preg_replace('/[^A-Za-z0-9]/', '', $tracking).'.gif';
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, base64_decode($image));
        }

        return ['waybill' => $tracking, 'label_path' => $path];
    }

    /** "Test connection": a real quote from the ship-from address to London. */
    public function test(): array
    {
        return $this->quote(['AddressLine' => ['1 Oxford Street'], 'City' => 'London', 'PostalCode' => 'W1D 1AN', 'CountryCode' => 'GB'], 1.0);
    }

    private function to(array $a): array
    {
        $country = strtoupper((string) ($a['country'] ?? 'AE'));

        return array_filter([
            'AddressLine' => array_values(array_filter([mb_substr((string) ($a['line'] ?? $a['address_line'] ?? ''), 0, 35)])) ?: null,
            'City' => mb_substr((string) ($a['city'] ?? ''), 0, 30) ?: null,
            'StateProvinceCode' => in_array($country, ['US', 'CA'], true) ? \App\Support\States::code($country, (string) ($a['region'] ?? '')) : null,
            'PostalCode' => (string) ($a['postcode'] ?? '') ?: null,
            'CountryCode' => $country,
        ]);
    }

    private function from(): array
    {
        $s = settings();

        return array_filter([
            'AddressLine' => array_values(array_filter([(string) $s->get('shipping.ups_from_line')])) ?: null,
            'City' => (string) $s->get('shipping.ups_from_city', 'Dubai'),
            'PostalCode' => (string) $s->get('shipping.ups_from_postcode') ?: null,
            'CountryCode' => strtoupper((string) $s->get('shipping.ups_from_country', 'AE')),
        ]);
    }

    private function kg(int $grams): float
    {
        $fallback = (float) settings()->get('shipping.ups_default_kg', 0.4);

        return max(0.1, $grams > 0 ? ceil($grams / 100) / 10 : $fallback);
    }

    /** A UPS amount in the base currency (Settings → Currencies holds units per base unit). */
    private function toBase(float $amount, string $currency, string $base): Money
    {
        if (strtoupper($currency) !== strtoupper($base)) {
            $rate = (float) (Currency::query()->where('code', strtoupper($currency))->value('exchange_rate') ?: 0);
            if ($rate <= 0) {
                throw new RuntimeException("No exchange rate for {$currency}.");
            }
            $amount /= $rate;
        }

        return Money::of(number_format(round($amount, 2), 2, '.', ''), $base);
    }

    private function storeName(): string
    {
        return mb_substr((string) (settings()->trans('general.store_name', 'en') ?: config('app.name')), 0, 35);
    }

    private function base(): string
    {
        return $this->isTestMode() ? self::TEST : self::LIVE;
    }

    private function token(): string
    {
        return Cache::remember('ups:token:'.($this->isTestMode() ? 't' : 'l').':'.md5((string) config('services.ups.client_id')), 3000, function () {
            $response = Http::asForm()->withBasicAuth((string) config('services.ups.client_id'), (string) config('services.ups.client_secret'))
                ->withHeaders(['x-merchant-id' => (string) config('services.ups.account_number')])
                ->timeout(15)->post($this->base().'/security/v1/oauth/token', ['grant_type' => 'client_credentials']);
            if ($response->failed() || ! $response->json('access_token')) {
                throw new RuntimeException('UPS refused the client ID or secret (HTTP '.$response->status().').');
            }

            return (string) $response->json('access_token');
        });
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(20)
            ->withHeaders(['transId' => bin2hex(random_bytes(8)), 'transactionSrc' => 'store']);
    }

    private function guard(\Illuminate\Http\Client\Response $response): void
    {
        if ($response->failed()) {
            $errors = collect($response->json('response.errors') ?? [])->map(fn ($e) => trim(($e['code'] ?? '').' '.($e['message'] ?? '')))->filter()->implode('; ');
            throw new RuntimeException($errors ?: 'UPS didn’t answer (HTTP '.$response->status().').');
        }
    }
}
