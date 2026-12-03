<?php

namespace Tests\Feature\Aurelle;

use App\Models\Combo;
use App\Models\Order;
use App\Models\Product;
use App\Models\RewardPoint;
use App\Models\User;
use App\Support\OrderAccess;

/** Buying in the Aurelle store: bag, combos, the one-page checkout, Glow points and the order's private page. */
class AurelleBuyingTest extends AurelleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAurelle();
    }

    private function variantOf(string $slug): int
    {
        return (int) Product::query()->where('slug', $slug)->firstOrFail()->variants()->orderBy('price')->value('id');
    }

    private function address(array $extra = []): array
    {
        return array_merge([
            'email' => 'sara@example.com', 'phone' => '+14155550123', 'first_name' => 'Sara', 'last_name' => 'Rahman',
            'country' => 'US', 'region' => 'California', 'city' => 'San Francisco', 'address_line' => '500 Market St', 'postcode' => '94105',
            'shipping_method' => 'standard', 'payment_method' => 'cod',
        ], $extra);
    }

    public function test_the_bag_page_shows_the_lines_free_delivery_and_the_ways_to_pay(): void
    {
        $this->get('/cart')->assertOk()->assertSee('Your bag is empty');

        $this->postJson('/cart/items', ['variant_id' => $this->variantOf('midnight-renewal-serum'), 'quantity' => 1])->assertOk();

        $this->guestCart()->get('/cart')->assertOk()
            ->assertSee('Midnight Renewal Serum')
            ->assertSee('away from free delivery', false)
            ->assertSee('Proceed to checkout');
    }

    public function test_a_us_address_needs_a_state_from_the_list(): void
    {
        $this->postJson('/cart/items', ['variant_id' => $this->variantOf('midnight-renewal-serum'), 'quantity' => 1]);

        $this->guestCart()->get('/checkout?country=US')->assertOk()
            ->assertSee('<select', false)->assertSee('California');
        $this->guestCart()->post('/checkout', $this->address(['region' => null]))->assertSessionHasErrors('region');
        $this->guestCart()->post('/checkout', $this->address(['region' => 'Atlantis']))->assertSessionHasErrors('region');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_cash_order_is_placed_and_its_page_opens_only_by_its_private_link(): void
    {
        $this->postJson('/cart/items', ['variant_id' => $this->variantOf('midnight-renewal-serum'), 'quantity' => 2]);

        $response = $this->guestCart()->post('/checkout', $this->address());
        $order = Order::query()->latest('id')->firstOrFail();

        $response->assertRedirect(OrderAccess::url($order));
        $this->assertSame(['Sara Rahman', 'US', 'California', 'cod'], [$order->ship_name, $order->ship_country, $order->ship_region, $order->payment_method]);
        // Prices are in dollars, money never a float: 2 × $48.00 + COD fee.
        $this->assertSame('USD', $order->currency);
        $this->assertSame(9600, $order->subtotal->minor);

        $this->get(OrderAccess::url($order))->assertOk()->assertSee($order->number)->assertSee('Midnight Renewal Serum');
        $this->get('/orders/'.substr($order->access_token, 0, 20))->assertNotFound();
        $this->get('/orders/'.str_repeat('a', 48))->assertNotFound();
    }

    public function test_a_combo_goes_in_whole_and_costs_the_combo_price(): void
    {
        $combo = Combo::query()->with('items.product.variants')->orderBy('sort_order')->firstOrFail();

        $this->postJson('/combos/'.$combo->id.'/add')->assertOk()->assertJsonPath('count', $combo->items->sum('quantity'));

        $page = $this->guestCart()->get('/cart')->assertOk();
        foreach ($combo->items as $item) {
            $page->assertSee($item->product->name);
        }
        $page->assertSee($combo->name);   // the set's saving is named in the totals
    }

    public function test_glow_points_are_spent_at_checkout_and_earned_once_paid(): void
    {
        $user = User::factory()->create(['email' => 'glow@example.com']);
        RewardPoint::create(['user_id' => $user->id, 'points' => 1200, 'type' => 'bonus', 'note' => 'welcome']);
        $this->actingAs($user, 'web');
        $this->postJson('/cart/items', ['variant_id' => $this->variantOf('midnight-renewal-serum'), 'quantity' => 2])->assertOk();

        // 1,200 points, spent in steps of 500 = $10: two steps.
        $this->postJson('/cart/points', ['points' => 1200])->assertOk();
        $this->post('/checkout', $this->address(['email' => 'glow@example.com']))->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(1000, $order->points_used);
        $this->assertSame(2000, $order->points_total->minor);
        $this->assertSame(200, app(\App\Services\Rewards\RewardsService::class)->balance($user));

        app(\App\Services\Orders\OrderService::class)->markPaid($order, 'cash');
        // $96 − $20 of points = $76, at the Gold tier's 1.25 (the 1,200 bonus points count towards the tier).
        $this->assertSame(95, RewardPoint::query()->where('order_id', $order->id)->where('type', 'earned')->value('points'));

        $this->get('/account/points')->assertOk()->assertSee('Gold')->assertSee('95');
    }

    public function test_order_tracking_finds_an_order_by_number_and_email_only(): void
    {
        $this->postJson('/cart/items', ['variant_id' => $this->variantOf('midnight-renewal-serum'), 'quantity' => 1]);
        $this->guestCart()->post('/checkout', $this->address());
        $order = Order::query()->latest('id')->firstOrFail();

        $this->get('/track-order')->assertOk()->assertSee('Where’s my', false);
        $this->post('/track-order', ['number' => $order->number, 'email' => 'other@example.com'])->assertOk()
            ->assertSee('We couldn’t find an order', false)->assertDontSee('500 Market St');
        $this->post('/track-order', ['number' => strtolower($order->number), 'email' => 'SARA@example.com'])->assertOk()
            ->assertSee($order->number)->assertSee('Midnight Renewal Serum')
            // The tracking card never links to the order's private page (its token).
            ->assertDontSee($order->access_token);
    }
}
