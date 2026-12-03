<?php

namespace Tests\Feature\Aurelle;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\Payments\PayPalGateway;
use App\Support\OrderAccess;
use Illuminate\Support\Facades\Http;

/** PayPal (sent to PayPal, captured on return or by webhook, refunded) and UPS live rates at checkout — both APIs faked. */
class AurelleCarriersAndPayPalTest extends AurelleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAurelle();
    }

    private function bag(): void
    {
        $variant = Product::query()->where('slug', 'midnight-renewal-serum')->firstOrFail()->variants()->value('id');
        $this->postJson('/cart/items', ['variant_id' => $variant, 'quantity' => 1])->assertOk();
    }

    private function checkout(array $extra): \Illuminate\Testing\TestResponse
    {
        return $this->guestCart()->post('/checkout', array_merge([
            'email' => 'sam@example.com', 'phone' => '+14155550123', 'first_name' => 'Sam', 'last_name' => 'Lee', 'country' => 'US', 'region' => 'California',
            'city' => 'San Francisco', 'address_line' => '500 Market St', 'postcode' => '94105', 'shipping_method' => 'standard',
        ], $extra));
    }

    private function payPalOn(): void
    {
        config(['services.paypal' => ['client_id' => 'cid', 'secret' => 'sec', 'webhook_id' => 'WH-1']]);
        settings()->setMany('payments', ['paypal_enabled' => true, 'paypal_mode' => 'sandbox']);
    }

    private function fakePayPal(string $status = 'COMPLETED', string $value = '54.00'): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3000]),
            '*/v2/checkout/orders' => Http::response(['id' => 'PP-1', 'status' => 'PAYER_ACTION_REQUIRED', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PP-1']]]),
            '*/v2/checkout/orders/PP-1/capture' => Http::response(['id' => 'PP-1', 'status' => 'COMPLETED']),
            '*/v2/checkout/orders/PP-1' => Http::response(['id' => 'PP-1', 'status' => $status,
                'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP-1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => $value]]]]]]]),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
            '*/v2/payments/captures/CAP-1/refund' => Http::response(['id' => 'REF-1', 'status' => 'COMPLETED']),
        ]);
    }

    public function test_paypal_is_offered_only_when_switched_on_with_keys(): void
    {
        $this->bag();
        $this->guestCart()->get('/checkout')->assertDontSee('data-pay="paypal"', false);

        $this->payPalOn();
        $this->assertTrue(app(PayPalGateway::class)->isAvailable());
        $this->assertSame('USD', app(PayPalGateway::class)->currency());
        $this->guestCart()->get('/checkout')->assertSee('data-pay="paypal"', false);
    }

    public function test_a_paypal_order_is_sent_to_paypal_and_paid_when_the_customer_comes_back(): void
    {
        $this->payPalOn();
        $this->fakePayPal();
        $this->bag();

        $this->checkout(['payment_method' => 'paypal'])->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PP-1');
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(5400, $order->grand_total->minor, '$48 + $6 standard delivery');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v2/checkout/orders') && $r['purchase_units'][0]['amount'] === ['currency_code' => 'USD', 'value' => '54.00']);

        $this->get('/checkout/paypal/'.$order->access_token.'?token=PP-1')->assertRedirect(OrderAccess::url($order));
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame('CAP-1', Payment::query()->where('reference', 'PP-1')->first()->data['capture_id']);

        $this->assertSame('REF-1', app(PayPalGateway::class)->refund(Payment::query()->where('reference', 'PP-1')->first(), 1000, 'refund-1'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/captures/CAP-1/refund') && $r['amount'] === ['currency_code' => 'USD', 'value' => '10.00']);
    }

    public function test_a_paypal_capture_for_the_wrong_amount_does_not_pay_the_order(): void
    {
        $this->payPalOn();
        $this->fakePayPal('COMPLETED', '1.00');
        $this->bag();
        $this->checkout(['payment_method' => 'paypal']);
        $order = Order::query()->latest('id')->firstOrFail();

        $this->get('/checkout/paypal/'.$order->access_token.'?token=PP-1');
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
    }

    public function test_the_paypal_webhook_is_checked_with_paypal_first(): void
    {
        $this->payPalOn();
        $this->fakePayPal();
        $this->bag();
        $this->checkout(['payment_method' => 'paypal']);
        $order = Order::query()->latest('id')->firstOrFail();

        config(['services.paypal.webhook_id' => null]);
        $this->postJson('/webhooks/paypal', ['resource' => ['id' => 'PP-1']])->assertStatus(401);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        config(['services.paypal.webhook_id' => 'WH-1']);
        $this->postJson('/webhooks/paypal', ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'PP-1']])->assertOk();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_ups_live_rates_join_the_flat_rates_at_checkout(): void
    {
        config(['services.ups' => ['client_id' => 'u', 'client_secret' => 's', 'account_number' => 'A1B2C3']]);
        settings()->setMany('shipping', ['ups_enabled' => true, 'ups_tested_at' => now()->toIso8601String(), 'ups_services' => ['08'], 'ups_markup' => 10]);
        Http::fake([
            '*/security/v1/oauth/token' => Http::response(['access_token' => 'ups-tok', 'expires_in' => 3600]),
            '*/api/rating/*' => Http::response(['RateResponse' => ['RatedShipment' => [
                ['Service' => ['Code' => '08'], 'TotalCharges' => ['MonetaryValue' => '20.00', 'CurrencyCode' => 'USD'], 'GuaranteedDelivery' => ['BusinessDaysInTransit' => '3']],
                ['Service' => ['Code' => '07'], 'TotalCharges' => ['MonetaryValue' => '45.00', 'CurrencyCode' => 'USD']],
            ]]]),
        ]);
        $this->bag();

        // Only the chosen service, with the 10% markup: $22.00.
        $this->guestCart()->get('/checkout?country=US')->assertOk()
            ->assertSee('UPS Worldwide Expedited')->assertSee('$22.00')->assertDontSee('UPS Worldwide Express<', false);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/rating/') && $r['RateRequest']['Shipment']['ShipTo']['Address']['CountryCode'] === 'US');

        $this->checkout(['payment_method' => 'cod', 'shipping_method' => 'ups_08'])->assertRedirect();
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame([2200, 'ups_08'], [$order->shipping_total->minor, $order->shipping_method]);
    }
}
