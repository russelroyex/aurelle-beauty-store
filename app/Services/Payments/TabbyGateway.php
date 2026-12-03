<?php

namespace App\Services\Payments;

use App\Models\Currency;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Settings\SettingsService;
use App\Support\Localization;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Tabby — pay in 4 interest-free instalments (https://docs.tabby.ai).
 *
 * The customer is sent to Tabby's own checkout; when they come back (or Tabby calls the
 * webhook) the payment is looked up at Tabby, captured in full and the order marked paid.
 * Nothing is trusted from the browser or the webhook body without that lookup.
 *
 * Tabby takes dirhams (or riyals): a store whose base currency is something else is charged
 * in the Tabby currency at that currency's rate (Settings → Currencies). What was charged is
 * kept on the payment, so refunds go back at the same rate.
 */
class TabbyGateway implements PaymentGateway
{
    public const API = 'https://api.tabby.ai';

    /** Currencies Tabby accepts. */
    public const CURRENCIES = ['AED', 'SAR', 'KWD'];

    public function __construct(private SettingsService $settings) {}

    public function code(): string
    {
        return 'tabby';
    }

    public function label(): string
    {
        return __('store.checkout.tabby');
    }

    public function description(): ?string
    {
        return __('store.checkout.tabby_text');
    }

    public function isConfigured(): bool
    {
        return filled(config('services.tabby.secret_key')) && filled(config('services.tabby.merchant_code'));
    }

    public function isTestMode(): bool
    {
        return str_starts_with((string) config('services.tabby.secret_key'), 'sk_test_');
    }

    /** The currency Tabby is paid in: the store's own if Tabby takes it, else AED. */
    public function currency(): string
    {
        $base = strtoupper((string) config('store.base_currency'));

        return in_array($base, self::CURRENCIES, true) ? $base : 'AED';
    }

    /** Units of the Tabby currency per unit of the base currency (1 when they are the same). */
    public function rate(): ?string
    {
        if ($this->currency() === strtoupper((string) config('store.base_currency'))) {
            return '1';
        }
        $rate = Currency::query()->where('code', $this->currency())->value('exchange_rate');

        return $rate !== null && (float) $rate > 0 ? (string) $rate : null;
    }

    public function isAvailable(): bool
    {
        return $this->settings->bool('payments.tabby_enabled') && $this->isConfigured() && $this->rate() !== null;
    }

    public function fee(): string
    {
        return '0.00';
    }

    /** A base-currency amount in the Tabby currency, as Tabby wants it ("5499.00"). */
    public function toTabby(Money $amount): string
    {
        return number_format(round((float) $amount->toDecimal() * (float) $this->rate(), 2), 2, '.', '');
    }

    /** One of four instalments, in the base currency (for "4 payments of …" on the storefront). */
    public static function instalment(Money $total): Money
    {
        return Money::ofMinor(intdiv($total->minor + 3, 4), $total->currency);
    }

    public function start(Order $order): string
    {
        $order->loadMissing('items');
        $localization = app(Localization::class);
        $lang = $order->locale === 'ar' ? 'ar' : 'en';
        $user = $order->user;

        $response = $this->client()->post(self::API.'/api/v2/checkout', [
            'payment' => [
                'amount' => $this->toTabby($order->grand_total),
                'currency' => $this->currency(),
                'description' => __('store.checkout.stripe_item', ['number' => $order->number], $order->locale),
                'buyer' => ['name' => $order->ship_name, 'email' => $order->email, 'phone' => (string) ($order->phone ?: $order->ship_phone)],
                'buyer_history' => [
                    'registered_since' => ($user?->created_at ?? $order->created_at)->toIso8601String(),
                    'loyalty_level' => $user ? $user->orders()->where('payment_status', 'paid')->count() : 0,
                ],
                'shipping_address' => [
                    'city' => (string) $order->ship_city,
                    'address' => trim($order->ship_address_line.' '.$order->ship_building),
                    'zip' => '00000',
                ],
                'order' => [
                    'reference_id' => $order->number,
                    'tax_amount' => $this->toTabby($order->tax_total),
                    'shipping_amount' => $this->toTabby($order->shipping_total),
                    'discount_amount' => $this->toTabby($order->discount_total),
                    'items' => $order->items->map(fn ($item) => [
                        'reference_id' => (string) ($item->sku ?: $item->id),
                        'title' => (string) $item->name,
                        'quantity' => (int) $item->quantity,
                        'unit_price' => $this->toTabby($item->unit_price),
                        'category' => __('store.checkout.tabby_category', [], $order->locale),
                    ])->values()->all(),
                ],
                'order_history' => [],
                'meta' => ['order_id' => (string) $order->number, 'customer' => (string) ($user?->id ?? '')],
            ],
            'lang' => $lang,
            'merchant_code' => (string) config('services.tabby.merchant_code'),
            'merchant_urls' => [
                'success' => $localization->route('checkout.tabby', ['token' => $order->access_token], $order->locale),
                'cancel' => $localization->route('orders.show', ['token' => $order->access_token], $order->locale).'?payment=cancelled',
                'failure' => $localization->route('orders.show', ['token' => $order->access_token], $order->locale).'?payment=failed',
            ],
        ]);

        $url = $response->json('configuration.available_products.installments.0.web_url');
        if ($response->failed() || $response->json('status') !== 'created' || ! $url) {
            $reason = $response->json('configuration.products.installments.rejection_reason') ?? $response->json('error') ?? $response->json('status') ?? $response->status();
            throw new RuntimeException('Tabby could not start the payment: '.$reason);
        }

        Payment::create([
            'order_id' => $order->id,
            'gateway' => 'tabby',
            'status' => 'pending',
            'amount' => $order->grand_total,
            'currency' => $order->currency,
            'reference' => (string) $response->json('payment.id'),
            'data' => ['charged_currency' => $this->currency(), 'charged_amount' => $this->toTabby($order->grand_total), 'rate' => $this->rate()],
        ]);

        return $url;
    }

    /** What Tabby says about a payment. */
    public function retrieve(string $paymentId): array
    {
        $response = $this->client()->get(self::API.'/api/v2/payments/'.rawurlencode($paymentId));
        if ($response->failed()) {
            throw new RuntimeException('Tabby payment could not be read: '.$response->status());
        }

        return (array) $response->json();
    }

    /**
     * Confirm a payment with Tabby: an authorised payment is captured in full, a closed one
     * is already captured. Returns true when the order is paid for.
     */
    public function confirm(Payment $payment): bool
    {
        $remote = $this->retrieve((string) $payment->reference);
        $status = strtoupper((string) ($remote['status'] ?? ''));
        $charged = (string) ($payment->data['charged_amount'] ?? $this->toTabby($payment->amount));

        if ($status === 'CLOSED') {
            return true;
        }
        if ($status !== 'AUTHORIZED' || abs((float) ($remote['amount'] ?? 0) - (float) $charged) > 0.01) {
            if (in_array($status, ['REJECTED', 'EXPIRED'], true)) {
                $payment->update(['status' => 'voided']);
            }

            return false;
        }

        $capture = $this->client()->post(self::API.'/api/v2/payments/'.rawurlencode((string) $payment->reference).'/captures', [
            'amount' => $charged,
            'reference_id' => 'capture-'.$payment->id,
        ]);
        if ($capture->failed()) {
            throw new RuntimeException('Tabby capture failed: '.($capture->json('error') ?? $capture->status()));
        }

        return true;
    }

    /** Refund part or all of a captured payment; $amountMinor is in the base currency. */
    public function refund(Payment $payment, int $amountMinor, string $idempotencyKey): string
    {
        $rate = (float) ($payment->data['rate'] ?? $this->rate() ?? 1);
        $amount = number_format(round($amountMinor / 100 * $rate, 2), 2, '.', '');

        $response = $this->client()->post(self::API.'/api/v2/payments/'.rawurlencode((string) $payment->reference).'/refunds', [
            'amount' => $amount,
            'reference_id' => $idempotencyKey,
        ]);
        if ($response->failed()) {
            throw new RuntimeException((string) ($response->json('error') ?? 'Tabby refund failed: '.$response->status()));
        }

        return (string) ($response->json('refunds.0.id') ?? $response->json('id') ?? $idempotencyKey);
    }

    /** Ask Tabby to call the webhook for this store (Settings → Payments → Register webhook). */
    public function registerWebhook(string $url): void
    {
        $response = $this->client()->withHeaders(['X-Merchant-Code' => (string) config('services.tabby.merchant_code')])
            ->post(self::API.'/api/v1/webhooks', [
                'url' => $url,
                'header' => ['title' => 'X-Webhook-Secret', 'value' => (string) config('services.tabby.webhook_secret')],
            ]);
        if ($response->failed()) {
            throw new RuntimeException((string) ($response->json('error') ?? 'Tabby webhook registration failed: '.$response->status()));
        }
    }

    /** "Test connection": a read-only request that proves the secret key and merchant code work. */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => __('admin.credentials.tabby_missing'), 'live' => false];
        }
        $response = $this->client()->withHeaders(['X-Merchant-Code' => (string) config('services.tabby.merchant_code')])->get(self::API.'/api/v1/webhooks');

        return $response->successful()
            ? ['ok' => true, 'message' => __($this->isTestMode() ? 'admin.credentials.tabby_ok_test' : 'admin.credentials.tabby_ok_live'), 'live' => ! $this->isTestMode()]
            : ['ok' => false, 'message' => (string) ($response->json('error') ?? 'HTTP '.$response->status()), 'live' => false];
    }

    private function client(): PendingRequest
    {
        return Http::withToken((string) config('services.tabby.secret_key'))
            ->acceptJson()
            ->timeout(20)
            ->retry(2, 500, fn ($e) => $e instanceof \Illuminate\Http\Client\ConnectionException
                || ($e instanceof \Illuminate\Http\Client\RequestException && $e->response->serverError()), throw: false);
    }
}
