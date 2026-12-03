<?php

namespace Tests\Feature\Content;

use App\Models\Page;
use App\Models\Product;
use App\Services\Settings\SettingsService;
use App\Support\RichText;
use Tests\Feature\Aurelle\AurelleTestCase;

/** HTML editor fields: cleaned on save, shown formatted, product texts fall back to store defaults. */
class RichTextTest extends AurelleTestCase
{
    public function test_unsafe_html_is_removed_but_formatting_is_kept(): void
    {
        $clean = RichText::clean('<p onclick="x()">Hi <strong>bold</strong><script>alert(1)</script> <a href="javascript:alert(1)">x</a> <a href="https://a.com">ok</a></p><img src=x onerror=alert(1)><h1>Title</h1>');

        $this->assertStringContainsString('<strong>bold</strong>', $clean);
        $this->assertStringContainsString('<a href="https://a.com" rel="noopener">ok</a>', $clean);
        $this->assertStringContainsString('<h2>Title</h2>', $clean);
        foreach (['script', 'onclick', 'onerror', 'javascript:', '<img'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean);
        }
        $this->assertSame('<p>Line one<br>'."\n".'two</p><p>Next</p>', RichText::clean("Line one\ntwo\n\nNext"));
    }

    public function test_models_clean_their_editor_fields_on_save(): void
    {
        $page = Page::create(['slug' => 'x', 'title' => ['en' => 'X'], 'body' => ['en' => '<h2>Q</h2><p>A<script>bad()</script></p>']]);
        $this->assertSame('<h2>Q</h2><p>A</p>', $page->fresh()->getTranslation('body', 'en'));
    }

    public function test_product_page_uses_the_products_texts_then_the_store_defaults(): void
    {
        $this->seedAurelle();
        $product = Product::query()->where('slug', 'like', 'ambre-santal-eau-de-parfum%')->firstOrFail();
        $product->setTranslation('description', 'en', '<p>Own <strong>bold</strong> text</p><table><tr><td>Cell</td></tr></table>');
        $product->delivery_returns = null;
        $product->save();
        app(SettingsService::class)->setMany('product_page', ['delivery_returns' => ['en' => '<p>Store-wide delivery words</p>']]);

        $this->get('/products/'.$product->slug)->assertOk()
            ->assertSee('<p>Own <strong>bold</strong> text</p>', false)
            ->assertSee('<td>Cell</td>', false)
            ->assertSee('Store-wide delivery words');
    }

    public function test_content_pages_show_their_formatted_text(): void
    {
        $this->seedAurelle();

        $this->get('/pages/about')->assertOk()->assertSeeInOrder(['Our story', 'Beauty,', 'thoughtfully curated', 'From a London studio to'], false);
        $this->get('/pages/privacy-policy')->assertOk()->assertSeeInOrder(['Privacy Policy', 'Information we collect'], false);
        $this->get('/pages/faq')->assertOk()->assertSeeInOrder(['Help centre', 'Frequently asked', 'Orders &amp; shipping', 'How long does delivery take?'], false);
    }
}
