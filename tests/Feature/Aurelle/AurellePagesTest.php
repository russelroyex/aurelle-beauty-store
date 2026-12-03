<?php

namespace Tests\Feature\Aurelle;

use App\Models\Article;
use App\Models\Brand;
use App\Models\User;

/** Every Aurelle page opens in English and Arabic, with the design's markup and no missing texts. */
class AurellePagesTest extends AurelleTestCase
{
    private const GUEST = ['/', '/shop', '/collections/skincare', '/collections/sale', '/search?q=serum', '/search', '/search?q=x', '/products/midnight-renewal-serum',
        '/products/second-skin-serum-foundation', '/cart', '/wishlist', '/combos', '/brands', '/journal', '/pages/about', '/pages/contact',
        '/pages/faq', '/pages/privacy-policy', '/pages/terms-and-conditions', '/pages/shipping-returns', '/track-order', '/login', '/register',
        '/forgot-password'];

    private const ACCOUNT = ['/account', '/account/orders', '/account/addresses', '/account/addresses/new', '/account/profile', '/account/points',
        '/account/reviews', '/account/wishlist', '/account/payment-methods'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAurelle();
    }

    private function assertPage(string $url, string $locale): void
    {
        $response = $this->get(($locale === 'ar' ? '/ar' : '').($url === '/' && $locale === 'ar' ? '' : $url));
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString($locale === 'ar' ? 'dir="rtl"' : 'dir="ltr"', $html, $url);
        $this->assertDoesNotMatchRegularExpression('/\b(aurelle|store)\.[a-z0-9_]+\.[a-z0-9_]+/', strip_tags($html), "$locale $url shows a text key");
        $this->assertStringNotContainsStringIgnoringCase('nexa'.'tech', $html, $url);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $html, "$url has an inline event handler (the CSP blocks them)");
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bnonce=)(?![^>]*\bsrc=)(?![^>]*type="application\/(ld\+)?json")[^>]*>/', $html, "$url has an inline script without the nonce");
    }

    public function test_every_guest_page_opens_in_both_languages(): void
    {
        $brand = Brand::query()->orderBy('position')->firstOrFail();
        $article = Article::query()->firstOrFail();
        foreach ([...self::GUEST, '/brands/'.$brand->slug, '/journal/'.$article->slug] as $url) {
            $this->assertPage($url, 'en');
            $this->assertPage($url, 'ar');
        }
    }

    public function test_every_account_page_opens_for_the_signed_in_customer(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        foreach (self::ACCOUNT as $url) {
            $this->assertPage($url, 'en');
            $this->assertPage($url, 'ar');
        }
    }

    public function test_the_pages_use_the_designs_markup(): void
    {
        $this->get('/')->assertSee('class="home-hero-section', false)->assertSee('class="home-flash-sale-section', false)
            ->assertSee('Up to 30% off glow serums')->assertSee('data-cd=', false);
        $this->get('/products/midnight-renewal-serum')->assertSee('product-detail-section', false)
            ->assertSee('Delivery &amp; returns', false)->assertSee('Free delivery');
        $this->get('/combos')->assertSee('Rituals,')->assertSee('better together');
        $this->get('/pages/contact')->assertSee('contact-section', false)->assertSee('name="subject"', false);
    }

    public function test_arabic_pages_carry_the_arabic_texts(): void
    {
        $this->get('/ar')->assertSee('خصم حتى 30% على سيرومات الإشراقة')->assertSee('تسوّقي حسب الفئة');
        $this->get('/ar/products/midnight-renewal-serum')->assertSee('أضيفي إلى الحقيبة')->assertSee('توصيل مجاني');
    }

    public function test_an_unknown_address_shows_the_designs_404(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('This page has wandered off');
        $this->get('/products/no-such-product')->assertNotFound();
        $this->get('/ar/no-such-page')->assertNotFound()->assertSee('يبدو أن هذه الصفحة ضلّت طريقها');
    }

    public function test_the_currency_switch_shows_dirhams_at_the_peg(): void
    {
        $this->get('/products/midnight-renewal-serum')->assertSee('$48.00');
        $this->post('/currency', ['currency' => 'AED'])->assertRedirect();
        $this->get('/products/midnight-renewal-serum')->assertSee('176.28');   // 48 × 3.6725
    }
}
