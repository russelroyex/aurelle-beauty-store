<?php

namespace App\Services\Payments;

use App\Models\Currency;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Settings\SettingsService;
use App\Support\Localization;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayPal (Orders v2). The customer approves the payment on PayPal and comes back here; the
 * payment is then captured and the order marked paid. Nothing from the browser or a webhook
 * is trusted without asking PayPal (capture() / confirm()).
 *
 * PayPal takes most major currencies but not the dirham: a store whose base currency PayPal
 * doesn't take is charged in US dollars at the rate in Settings → Currencies. What was charged
 * is kept on the payment, so refunds go back at the same rate.
 */
class PayPalGateway implements PaymentGateway
{
    public const CURRENCIES = ['AUD', 'BRL', 'CAD', 'CNY', 'CZK', 'DKK', 'EUR', 'HKD', 'HUF', 'ILS', 'JPY', 'MYR', 'MXN', 'TWD', 'NZD', 'NOK', 'PHP', 'PLN', 'GBP', 'SGD', 'SEK', 'CHF', 'THB', 'USD'];

    public function __construct(private SettingsService $settings) {}

    public function code(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return __('store.checkout.paypal');
    }

    public function description(): ?string
    {
        return __('store.checkout.paypal_text');
    }

    public function isConfigured(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.secret'));
    }

    public function isTestMode(): bool
    {
        return $this->settings->get('payments.paypal_mode', 'sandbox') !== 'live';
    }

    public function currency(): string
    {
        $base = strtoupper((string) config('store.base_currency'));

        return in_array($base, self::CURRENCIES, true) ? $base : 'USD';
    }

    /** Units of the PayPal currency per unit of the base currency. */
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
        return $this->settings->bool('payments.paypal_enabled') && $this->isConfigured() && $this->rate() !== null;
    }

    public function fee(): string
    {
        return '0.00';
    }

    public function toPayPal(Money $amount): string
    {
        $decimals = $this->currency() === 'JPY' || $this->currency() === 'HUF' || $this->currency() === 'TWD' ? 0 : 2;

        return number_format(round((float) $amount->toDecimal() * (float) $this->rate(), $decimals), $decimals, '.', '');
    }

    public function start(Order $order): string
    {
        $localization = app(Localization::class);
        $back = $localization->route('checkout.paypal', ['token' => $order->access_token], $order->locale);
        $response = $this->client()->withHeaders(['PayPal-Request-Id' => 'order-'.$order->id.'-'.$order->payments()->count()])
            ->post($this->api().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $order->number,
                    'custom_id' => (string) $order->id,
                    'description' => __('store.checkout.stripe_item', ['number' => $order->number], $order->locale),
                    'amount' => ['currency_code' => $this->currency(), 'value' => $this->toPayPal($order->grand_total)],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name' => mb_substr((string) (settings()->trans('general.store_name', $order->locale) ?: config('app.name')), 0, 127),
                    'locale' => $order->locale === 'ar' ? 'ar-EG' : 'en-US',
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => $back,
                    'cancel_url' => $localization->route('orders.show', ['token' => $order->access_token], $order->locale).'?payment=cancelled',
                ]]],
            ]);

        $url = collect($response->json('links') ?? [])->firstWhere('rel', 'payer-action')['href'] ?? null;
        if ($response->failed() || ! $url) {
            throw new RuntimeException('PayPal could not start the payment: '.($response->json('message') ?? $response->status()));
        }

        Payment::create([
            'order_id' => $order->id, 'gateway' => 'paypal', 'status' => 'pending',
            'amount' => $order->grand_total, 'currency' => $order->currency,
            'reference' => (string) $response->json('id'),
            'data' => ['charged_currency' => $this->currency(), 'charged_amount' => $this->toPayPal($order->grand_total), 'rate' => $this->rate()],
        ]);

        return $url;
    }

    /**
     * Capture an approved PayPal order (or find its capture if that already happened).
     * True when PayPal holds the full amount for this payment.
     */
    public function capture(Payment $payment): bool
    {
        $id = rawurlencode((string) $payment->reference);
        $remote = $this->client()->get($this->api().'/v2/checkout/orders/'.$id);
        if ($remote->failed()) {
            throw new RuntimeException('PayPal order could not be read: '.$remote->status());
        }
        if ($remote->json('status') === 'APPROVED') {
            $remote = $this->client()->withHeaders(['PayPal-Request-Id' => 'capture-'.$payment->id])->post($this->api().'/v2/checkout/orders/'.$id.'/capture');
            if ($remote->failed() && $remote->json('details.0.issue') !== 'ORDER_ALREADY_CAPTURED') {
                throw new RuntimeException('PayPal capture failed: '.($remote->json('details.0.description') ?? $remote->status()));
            }
            $remote = $this->client()->get($this->api().'/v2/checkout/orders/'.$id);
        }

        $capture = $remote->json('purchase_units.0.payments.captures.0');
        $charged = (string) ($payment->data['charged_amount'] ?? $this->toPayPal($payment->amount));
        $ok = $remote->json('status') === 'COMPLETED' && ($capture['status'] ?? null) === 'COMPLETED'
            && strtoupper((string) ($capture['amount']['currency_code'] ?? '')) === strtoupper((string) ($payment->data['charged_currency'] ?? $this->currency()))
            && abs((float) ($capture['amount']['value'] ?? 0) - (float) $charged) < 0.01;

        if ($ok) {
            $payment->forceFill(['data' => array_merge((array) $payment->data, ['capture_id' => $capture['id']])])->save();
        }

        return $ok;
    }

    /** Refund part or all of a captured payment; $amountMinor is in the base currency. */
    public function refund(Payment $payment, int $amountMinor, string $idempotencyKey): string
    {
        $capture = $payment->data['capture_id'] ?? null;
        if (! $capture) {
            throw new RuntimeException('This PayPal payment has no capture to refund.');
        }
        $rate = (float) ($payment->data['rate'] ?? $this->rate() ?? 1);
        $response = $this->client()->withHeaders(['PayPal-Request-Id' => $idempotencyKey])
            ->post($this->api().'/v2/payments/captures/'.rawurlencode((string) $capture).'/refund', [
                'amount' => ['currency_code' => (string) ($payment->data['charged_currency'] ?? $this->currency()), 'value' => number_format(round($amountMinor / 100 * $rate, 2), 2, '.', '')],
            ]);
        if ($response->failed()) {
            throw new RuntimeException((string) ($response->json('details.0.description') ?? $response->json('message') ?? 'PayPal refund failed: '.$response->status()));
        }

        return (string) ($response->json('id') ?? $idempotencyKey);
    }

    /** Check a webhook really comes from PayPal (verify-webhook-signature). */
    public function verifyWebhook(\Illuminate\Http\Request $request): bool
    {
        $webhookId = (string) config('services.paypal.webhook_id');
        if ($webhookId === '' || ! $this->isConfigured()) {
            return false;
        }
        $response = $this->client()->post($this->api().'/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'), 'cert_url' => $request->header('PAYPAL-CERT-URL'),
            'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'), 'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'), 'webhook_id' => $webhookId,
            'webhook_event' => json_decode($request->getContent(), true),
        ]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    /** Settings → Payments → Register webhook: returns the webhook id PayPal gives it. */
    public function registerWebhook(string $url): string
    {
        $response = $this->client()->post($this->api().'/v1/notifications/webhooks', [
            'url' => $url,
            'event_types' => [['name' => 'CHECKOUT.ORDER.APPROVED'], ['name' => 'PAYMENT.CAPTURE.COMPLETED']],
        ]);
        if ($response->failed() || ! $response->json('id')) {
            throw new RuntimeException((string) ($response->json('details.0.description') ?? $response->json('message') ?? 'PayPal webhook registration failed: '.$response->status()));
        }

        return (string) $response->json('id');
    }

    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => __('admin.credentials.paypal_missing'), 'live' => false];
        }
        try {
            $this->token(fresh: true);
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'live' => false];
        }

        return ['ok' => true, 'message' => __($this->isTestMode() ? 'admin.credentials.paypal_ok_test' : 'admin.credentials.paypal_ok_live'), 'live' => ! $this->isTestMode()];
    }

    private function api(): string
    {
        return $this->isTestMode() ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    private function token(bool $fresh = false): string
    {
        $key = 'paypal:token:'.($this->isTestMode() ? 's' : 'l').':'.md5((string) config('services.paypal.client_id'));
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, 3000, function () {
            $response = Http::asForm()->withBasicAuth((string) config('services.paypal.client_id'), (string) config('services.paypal.secret'))
                ->timeout(15)->post($this->api().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
            if ($response->failed() || ! $response->json('access_token')) {
                throw new RuntimeException(__('admin.credentials.paypal_refused', ['status' => $response->status()]));
            }

            return (string) $response->json('access_token');
        });
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->asJson()->timeout(20)
            ->retry(2, 500, fn ($e) => $e instanceof \Illuminate\Http\Client\ConnectionException, throw: false);
    }
}
