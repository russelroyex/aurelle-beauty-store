<?php

namespace Tests\Feature\Checkout;

use App\Enums\PaymentStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\TabbyGateway;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Aurelle\AurelleTestCase;

/**
 * Tabby: offered at checkout, the customer sent to Tabby, the payment confirmed with Tabby and
 * captured, the webhook, refunds — Tabby's API faked. Run in the Aurelle dollar store, so it
 * also covers charging in dirhams from a USD base.
 */
class TabbyTest extends AurelleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAurelle();
        config(['services.tabby' => ['public_key' => 'pk_test_abc', 'secret_key' => 'sk_test_abc', 'merchant_code' => 'aurelle_store', 'webhook_secret' => 'a-long-webhook-secret']]);
        app(SettingsService::class)->setMany('payments', ['tabby_enabled' => true]);
    }

    /** The order's total in dirhams, as Tabby is sent it (the store is priced in dollars). */
    private function aed(Order $order): string
    {
        return number_format(round($order->grand_total->minor * 3.6725) / 100, 2, '.', '');
    }

    private function placeTabbyOrder(): Order
    {
        Http::fake(['api.tabby.ai/api/v2/checkout' => Http::response([
            'id' => 'sess-1', 'status' => 'created',
            'payment' => ['id' => 'pay-123', 'status' => 'CREATED'],
            'configuration' => ['available_products' => ['installments' => [['web_url' => 'https://checkout.tabby.ai/?sessionId=sess-1']]]],
        ])]);
        $variant = \App\Models\Product::query()->where('slug', 'like', 'ambre-santal-eau-de-parfum%')->first()->variants()->orderBy('price')->first();
        $this->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertOk();

        $this->guestCart()->post('/checkout', [
            'name' => 'Omar Rahman', 'phone' => '+971501234567', 'email' => 'omar@example.com', 'address_line' => 'Tower 2',
            'country' => 'AE', 'city' => 'Business Bay', 'emirate' => 'dubai', 'shipping_method' => 'standard', 'payment_method' => 'tabby',
        ])->assertRedirect('https://checkout.tabby.ai/?sessionId=sess-1');

        return Order::query()->latest('id')->firstOrFail();
    }

    public function test_tabby_is_offered_only_when_switched_on_with_keys(): void
    {
        $this->assertTrue(app(TabbyGateway::class)->isAvailable());
        $this->assertSame('AED', app(TabbyGateway::class)->currency());

        app(SettingsService::class)->setMany('payments', ['tabby_enabled' => false]);
        $this->assertFalse(app(TabbyGateway::class)->isAvailable());

        app(SettingsService::class)->setMany('payments', ['tabby_enabled' => true]);
        config(['services.tabby.secret_key' => null]);
        $this->assertFalse(app(TabbyGateway::class)->isAvailable());
    }

    public function test_the_order_goes_to_tabby_in_dirhams(): void
    {
        $order = $this->placeTabbyOrder();

        $this->assertSame('tabby', $order->payment_method);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        // The dollar total at the AED peg (3.6725).
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/v2/checkout')
            && $request->hasHeader('Authorization', 'Bearer sk_test_abc')
            && $request['payment']['currency'] === 'AED'
            && $request['payment']['amount'] === $this->aed($order)
            && $request['merchant_code'] === 'aurelle_store'
            && $request['payment']['order']['reference_id'] === $order->number
            && str_contains($request['merchant_urls']['success'], '/checkout/tabby/'.$order->access_token));
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'gateway' => 'tabby', 'reference' => 'pay-123', 'status' => 'pending']);
    }

    public function test_coming_back_confirms_captures_and_marks_paid(): void
    {
        $order = $this->placeTabbyOrder();
        Http::fake([
            'api.tabby.ai/api/v2/payments/pay-123/captures' => Http::response(['id' => 'pay-123', 'status' => 'CLOSED']),
            'api.tabby.ai/api/v2/payments/pay-123' => Http::response(['id' => 'pay-123', 'status' => 'AUTHORIZED', 'amount' => $this->aed($order), 'currency' => 'AED']),
        ]);

        $this->get('/checkout/tabby/'.$order->access_token.'?payment_id=pay-123')
            ->assertRedirect('/orders/'.$order->access_token)->assertSessionHas('placed');

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/captures') && $request['amount'] === $this->aed($order));
    }

    public function test_a_payment_that_is_not_authorised_is_not_paid(): void
    {
        $order = $this->placeTabbyOrder();
        Http::fake(['api.tabby.ai/api/v2/payments/pay-123' => Http::response(['id' => 'pay-123', 'status' => 'REJECTED', 'amount' => $this->aed($order)])]);

        $this->get('/checkout/tabby/'.$order->access_token.'?payment_id=pay-123');

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame('voided', Payment::query()->where('reference', 'pay-123')->value('status'));
    }

    public function test_the_webhook_needs_the_secret_and_then_confirms_with_tabby(): void
    {
        $order = $this->placeTabbyOrder();

        $this->postJson('/webhooks/tabby', ['id' => 'pay-123', 'status' => 'authorized'])->assertStatus(401);
        $this->postJson('/webhooks/tabby', ['id' => 'pay-123'], ['X-Webhook-Secret' => 'wrong'])->assertStatus(401);

        Http::fake([
            'api.tabby.ai/api/v2/payments/pay-123/captures' => Http::response(['status' => 'CLOSED']),
            'api.tabby.ai/api/v2/payments/pay-123' => Http::response(['id' => 'pay-123', 'status' => 'AUTHORIZED', 'amount' => $this->aed($order)]),
        ]);
        $this->postJson('/webhooks/tabby', ['id' => 'pay-123', 'status' => 'authorized'], ['X-Webhook-Secret' => 'a-long-webhook-secret'])->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_refunds_go_back_to_tabby_at_the_same_rate(): void
    {
        $order = $this->placeTabbyOrder();
        Http::fake(['api.tabby.ai/api/v2/payments/pay-123/refunds' => Http::response(['id' => 'pay-123', 'refunds' => [['id' => 'ref-9']]])]);
        app(\App\Services\Orders\OrderService::class)->markPaid($order, 'pay-123');

        $reference = app(TabbyGateway::class)->refund(Payment::query()->where('reference', 'pay-123')->first(), 10000, 'refund-key-1');

        $this->assertSame('ref-9', $reference);
        // USD 100.00 → AED 367.25
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/refunds') && $request['amount'] === '367.25' && $request['reference_id'] === 'refund-key-1');
    }

    public function test_a_rejected_session_keeps_the_order_and_explains(): void
    {
        Http::fake(['api.tabby.ai/api/v2/checkout' => Http::response(['status' => 'rejected', 'configuration' => ['products' => ['installments' => ['rejection_reason' => 'order_amount_too_high']]]])]);
        $variant = \App\Models\Product::query()->where('slug', 'like', 'ambre-santal-eau-de-parfum%')->first()->variants()->orderBy('price')->first();
        $this->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1]);

        $response = $this->guestCart()->post('/checkout', [
            'name' => 'Omar Rahman', 'phone' => '+971501234567', 'email' => 'omar@example.com', 'address_line' => 'Tower 2',
            'country' => 'AE', 'city' => 'Business Bay', 'emirate' => 'dubai', 'shipping_method' => 'standard', 'payment_method' => 'tabby',
        ]);
        $order = Order::query()->latest('id')->firstOrFail();
        $response->assertRedirect('/orders/'.$order->access_token)->assertSessionHas('payment_error');
    }

    public function test_storefront_shows_tabby_where_the_design_does(): void
    {
        $pc = \App\Models\Product::query()->where('slug', 'like', 'ambre-santal-eau-de-parfum%')->first();
        $this->postJson('/cart/items', ['variant_id' => $pc->variants()->orderBy('price')->value('id'), 'quantity' => 1]);

        // The bag: "or 4 interest-free payments of … with tabby"; the checkout: Tabby as a way to pay.
        $this->guestCart()->get('/cart')->assertSee('or 4 interest-free payments of', false);
        $this->guestCart()->get('/checkout')->assertSee('data-pay="tabby"', false)->assertSee('data-tabby-note', false);

        app(SettingsService::class)->setMany('payments', ['tabby_enabled' => false]);
        $this->guestCart()->get('/cart')->assertDontSee('interest-free payments of', false);
        $this->guestCart()->get('/checkout')->assertDontSee('data-pay="tabby"', false);
    }

    public function test_admin_can_save_keys_and_switch_tabby_on(): void
    {
        config(['services.tabby' => ['public_key' => null, 'secret_key' => null, 'merchant_code' => null, 'webhook_secret' => null]]);
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->get('/admin/settings/payments')->assertOk()->assertSee('Tabby');
        $this->put('/admin/settings/credentials/tabby', ['secret_key' => 'not-a-key'])->assertSessionHasErrors('secret_key');
        $this->put('/admin/settings/credentials/tabby', ['public_key' => 'pk_test_123', 'secret_key' => 'sk_test_456', 'merchant_code' => 'aurelle_store', 'webhook_secret' => 'sixteen-chars-or-more'])
            ->assertSessionHasNoErrors();
        // Saved encrypted, applied into config like the .env values.
        app(\App\Services\Settings\SettingsService::class)->flush();
        app(\App\Services\Settings\Credentials::class)->apply();
        $this->assertSame('aurelle_store', config('services.tabby.merchant_code'));
        $this->assertTrue(app(TabbyGateway::class)->isConfigured());

        $this->put('/admin/settings/payments', ['cod_enabled' => '1', 'cod_fee' => '0', 'tabby_enabled' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(app(\App\Services\Settings\SettingsService::class)->bool('payments.tabby_enabled'));
    }

    public function test_the_security_policy_allows_the_redirect_to_tabby(): void
    {
        $this->assertStringContainsString('https://checkout.tabby.ai', $this->get('/')->headers->get('Content-Security-Policy'));
    }
}
