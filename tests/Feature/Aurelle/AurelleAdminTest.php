<?php

namespace Tests\Feature\Aurelle;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Combo;
use App\Models\Concern;
use App\Models\Media;
use App\Models\Product;
use App\Models\User;

/** The admin screens Aurelle adds or uses: concerns, combos, the journal, Glow rewards, theme content and the brand picture. */
class AurelleAdminTest extends AurelleTestCase
{
    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAurelle();
        $this->owner = Admin::factory()->create();
    }

    private function picture(): Media
    {
        return Media::query()->create(['disk' => 'public', 'directory' => 'media/x', 'original_name' => 'pic.jpg', 'mime_type' => 'image/jpeg', 'size' => 10, 'width' => 10, 'height' => 10, 'sizes' => []]);
    }

    public function test_every_aurelle_admin_screen_opens(): void
    {
        $this->actingAs($this->owner, 'admin');
        $combo = Combo::query()->firstOrFail();
        foreach (['/admin/concerns', '/admin/concerns/create', '/admin/concerns/'.Concern::query()->value('id').'/edit', '/admin/combos', '/admin/combos/create',
            '/admin/combos/'.$combo->id.'/edit', '/admin/articles', '/admin/articles/create', '/admin/articles/'.Article::query()->value('id').'/edit',
            '/admin/articles/categories', '/admin/rewards', '/admin/online-store/theme-content', '/admin/settings/accounts', '/admin/settings/payments',
            '/admin/settings/shipping', '/admin/brands/'.Brand::query()->value('id').'/edit', '/admin/products/'.Product::query()->value('id').'/edit',
            '/admin/customers/'.User::factory()->create()->id, '/admin/settings', '/admin/settings/notifications', '/admin/settings/demo-data'] as $url) {
            $html = strip_tags($this->get($url)->assertOk()->getContent());
            $this->assertDoesNotMatchRegularExpression('/\badmin\.[a-z_]+\.[a-z_.]+/', $html, "{$url} shows a text key");
        }
    }

    public function test_a_concern_is_created_with_its_picture_and_shown_on_the_home_page(): void
    {
        $media = $this->picture();
        $this->actingAs($this->owner, 'admin')->post('/admin/concerns', [
            'name' => ['en' => 'Redness', 'ar' => 'الاحمرار'], 'description' => ['en' => 'Calm flushed skin.'], 'ingredients' => ['en' => 'Centella · Azelaic acid'],
            'icon' => 'leaf', 'image_id' => $media->id, 'is_active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $concern = Concern::query()->where('slug', 'redness')->firstOrFail();
        $this->assertSame($media->id, $concern->image_id);
        $this->post('/admin/concerns', ['name' => ['en' => 'X'], 'icon' => 'rocket'])->assertSessionHasErrors('icon');

        auth('admin')->logout();
        $this->get('/')->assertSee('Redness');
        $this->get('/shop?concerns[]=redness')->assertOk();
    }

    public function test_a_combo_needs_two_products_and_a_price(): void
    {
        $this->actingAs($this->owner, 'admin');
        $ids = Product::query()->limit(2)->pluck('id');

        $this->post('/admin/combos', ['name' => ['en' => 'Duo'], 'price' => '20', 'items' => [['product_id' => $ids[0], 'quantity' => 1]]])->assertSessionHasErrors('items');
        $this->post('/admin/combos', ['name' => ['en' => 'Duo'], 'price' => '20.00', 'is_active' => 1,
            'items' => [['product_id' => $ids[0], 'quantity' => 1], ['product_id' => $ids[1], 'quantity' => 1]]])->assertRedirect()->assertSessionHasNoErrors();

        $combo = Combo::query()->where('slug', 'duo')->firstOrFail();
        $this->assertSame(2000, $combo->price->minor);
        auth('admin')->logout();
        $this->get('/combos')->assertSee('Duo');
    }

    public function test_a_journal_article_is_published_with_its_products(): void
    {
        $this->actingAs($this->owner, 'admin')->post('/admin/articles', [
            'title' => ['en' => 'Layering 101'], 'excerpt' => ['en' => 'Thin to thick.'], 'body' => ['en' => '<h2>Start thin</h2><p>Toner first.</p><script>alert(1)</script>'],
            'status' => 'published', 'published_at' => now()->subHour()->toDateTimeString(), 'product_ids' => [Product::query()->value('id')],
        ])->assertRedirect()->assertSessionHasNoErrors();

        auth('admin')->logout();
        $this->get('/journal')->assertSee('Layering 101');
        $this->get('/journal/layering-101')->assertOk()->assertSee('Start thin')->assertDontSee('alert(1)', false);
    }

    public function test_glow_rewards_settings_and_a_manual_adjustment(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($this->owner, 'admin')->put('/admin/rewards', [
            'enabled' => 1, 'name' => ['en' => 'Glow points', 'ar' => 'نقاط'], 'per_unit' => '2', 'release_days' => 7, 'step_points' => 400, 'step_value' => '5.00',
            'max_percent' => 40, 'expire_months' => 0, 'signup_bonus' => 0, 'review_bonus' => 25, 'birthday_bonus' => 100,
            'tiers' => [['name' => ['en' => 'Rose'], 'min' => 0, 'rate' => '1'], ['name' => ['en' => 'Gold'], 'min' => 800, 'rate' => '1.5']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(400, (int) settings()->get('rewards.step_points'));

        $this->post('/admin/customers/'.$customer->id.'/points', ['points' => 250, 'note' => 'Sorry for the wait'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(250, app(\App\Services\Rewards\RewardsService::class)->balance($customer));
        $this->get('/admin/customers/'.$customer->id)->assertSee('250');
    }

    public function test_theme_content_saves_the_sale_end_and_texts_and_texts_stay_escaped(): void
    {
        $this->actingAs($this->owner, 'admin')->put('/admin/online-store/theme-content', [
            'options' => ['flash_sale_ends' => '2030-01-02T10:00'],
            'texts' => ['checkout.by_placing_your_order' => ['en' => '<img src=x onerror=alert(1)> read :terms and :privacy']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->put('/admin/online-store/theme-content', ['options' => ['flash_sale_ends' => 'soon']])->assertSessionHasErrors('options.flash_sale_ends');

        auth('admin')->logout();
        app(\App\Services\Theme\ThemeTexts::class)->apply();   // what the next request does when it boots
        $this->get('/')->assertSee('data-cd="2030-01-02T10:00', false);
        $this->postJson('/cart/items', ['variant_id' => Product::query()->where('slug', 'midnight-renewal-serum')->firstOrFail()->variants()->value('id'), 'quantity' => 1]);
        // The admin's wording is escaped; only the links the view adds are HTML.
        $this->guestCart()->get('/checkout')->assertDontSee('<img src=x', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt; read <a href="http://localhost/pages/terms-and-conditions">Terms</a>', false);
    }

    public function test_a_brand_takes_a_picture(): void
    {
        $media = $this->picture();
        $brand = Brand::query()->firstOrFail();
        $this->actingAs($this->owner, 'admin')->put('/admin/brands/'.$brand->id, [
            'name' => ['en' => $brand->getTranslation('name', 'en')], 'slug' => $brand->slug, 'image_id' => $media->id, 'is_active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($media->id, $brand->fresh()->image_id);
    }

    public function test_only_the_right_roles_reach_the_new_screens(): void
    {
        $this->actingAs(Admin::factory()->create(['role' => 'content']), 'admin');
        $this->get('/admin/articles')->assertOk();
        $this->get('/admin/rewards')->assertForbidden();

        $this->actingAs(Admin::factory()->create(['role' => 'orders']), 'admin');
        $this->get('/admin/concerns')->assertForbidden();
        $this->get('/admin/combos')->assertForbidden();
    }
}
