<?php

namespace Tests\Feature\Security;

use App\Support\FrameAncestors;
use Tests\Feature\Aurelle\AurelleTestCase;

/**
 * ALLOW_FRAMING_FROM: other sites (a marketplace's live-demo iframe) may frame the public
 * pages; the admin panel never.
 */
class FramingTest extends AurelleTestCase
{
    private const SETTING = 'https://vibe96.com, https://www.vibe96.com/ javascript:alert(1)';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAurelle();
    }

    /** The landing page and a storefront page. */
    private function publicPages(): array
    {
        // (The test client drops the trailing slash of /landing/, so ask for the file itself.)
        return ['/landing/index.html', '/'];
    }

    public function test_without_the_setting_only_this_site_may_frame_public_pages(): void
    {
        config(['store.allow_framing_from' => '']);

        foreach ($this->publicPages() as $url) {
            $response = $this->get($url)->assertOk();
            preg_match('/frame-ancestors ([^;]*)/', (string) $response->headers->get('Content-Security-Policy'), $m);
            $this->assertSame("'self'", trim($m[1] ?? ''), $url);
            $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'), $url);
        }
    }

    public function test_listed_sites_may_frame_public_pages_and_invalid_values_are_ignored(): void
    {
        config(['store.allow_framing_from' => self::SETTING]);

        foreach ($this->publicPages() as $url) {
            $response = $this->get($url)->assertOk();
            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("frame-ancestors 'self' https://vibe96.com https://www.vibe96.com", $csp, $url);
            $this->assertFalse($response->headers->has('X-Frame-Options'), $url.' still sends X-Frame-Options');
            $this->assertStringNotContainsString('javascript', $csp, $url);
            $this->assertStringNotContainsString('alert', $csp, $url);
        }
    }

    public function test_the_admin_is_never_framable(): void
    {
        config(['store.allow_framing_from' => self::SETTING]);

        $response = $this->get('/admin/login')->assertOk();
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('vibe96', $response->headers->get('Content-Security-Policy'));
    }

    public function test_the_rest_of_the_policy_is_unchanged(): void
    {
        $strip = fn (string $csp) => preg_replace("/frame-ancestors [^;]*/", 'frame-ancestors X', $csp);

        config(['store.allow_framing_from' => '']);
        $before = $strip((string) $this->get('/')->headers->get('Content-Security-Policy'));
        $landingBefore = $strip((string) $this->get('/landing/index.html')->headers->get('Content-Security-Policy'));

        config(['store.allow_framing_from' => self::SETTING]);
        $after = $strip((string) $this->get('/')->headers->get('Content-Security-Policy'));
        $landingAfter = $strip((string) $this->get('/landing/index.html')->headers->get('Content-Security-Policy'));

        // The nonce differs per request; everything else must match.
        $nonce = fn (string $csp) => preg_replace("/'nonce-[^']+'/", "'nonce-N'", $csp);
        $this->assertSame($nonce($before), $nonce($after));
        $this->assertSame($landingBefore, $landingAfter);
        $this->assertSame('nosniff', $this->get('/')->headers->get('X-Content-Type-Options'));
    }

    public function test_the_helper_keeps_only_well_formed_origins(): void
    {
        config(['store.allow_framing_from' => " HTTPS://Vibe96.com/ https://vibe96.com,https://*.vibe96.com  http://localhost:8080 ftp://x.com https://a.com;script-src * 'unsafe-inline' https://*.*.x.com https://-bad.com https://x.com/path "]);

        $this->assertSame(['https://vibe96.com', 'https://*.vibe96.com', 'http://localhost:8080'], FrameAncestors::origins());
        $this->assertSame("'self' https://vibe96.com https://*.vibe96.com http://localhost:8080", FrameAncestors::value());
        $this->assertTrue(FrameAncestors::hasExtra());

        config(['store.allow_framing_from' => '']);
        $this->assertSame("'self'", FrameAncestors::value());
        $this->assertFalse(FrameAncestors::hasExtra());
    }
}
