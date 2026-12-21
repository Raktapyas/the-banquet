<?php

namespace Tests\Feature;

use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ManifestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SiteSettingSeeder::class);
    }

    #[Test]
    public function manifest_is_served_as_json_with_required_fields(): void
    {
        $response = $this->get('/manifest.webmanifest');

        $response->assertOk();
        $this->assertStringStartsWith(
            'application/manifest+json',
            (string) $response->headers->get('Content-Type'),
        );

        $manifest = $response->json();

        $this->assertSame('The Banquet — Kathmandu Valley', $manifest['name']);
        $this->assertSame('The Banquet', $manifest['short_name']);
        $this->assertSame(
            'Find and book banquet halls across Kathmandu, Lalitpur, and Bhaktapur.',
            $manifest['description'],
        );
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#fafaf9', $manifest['background_color']);
        $this->assertSame('#30140e', $manifest['theme_color']);
        $this->assertSame([
            ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ], $manifest['icons']);
    }

    #[Test]
    public function manifest_is_public_and_does_not_require_authentication(): void
    {
        $this->assertGuest();

        $this->get('/manifest.webmanifest')->assertOk();
    }

    #[Test]
    public function manifest_icons_exist_with_expected_dimensions(): void
    {
        $pngs = [
            'icons/icon-192.png' => 192,
            'icons/icon-512.png' => 512,
            'icons/icon-maskable-512.png' => 512,
            'icons/apple-touch-icon.png' => 180,
        ];

        foreach ($pngs as $path => $expectedSize) {
            $fullPath = public_path($path);

            $this->assertFileExists($fullPath, "Missing icon: {$path}");
            $this->assertGreaterThan(0, filesize($fullPath), "Empty icon: {$path}");

            $info = getimagesize($fullPath);

            $this->assertNotFalse($info, "Not a valid image: {$path}");
            $this->assertSame(IMAGETYPE_PNG, $info[2], "Not a PNG: {$path}");
            $this->assertSame($expectedSize, $info[0], "Wrong width for {$path}");
            $this->assertSame($expectedSize, $info[1], "Wrong height for {$path}");
        }

        $favicon = public_path('favicon.ico');

        $this->assertFileExists($favicon);
        $this->assertGreaterThan(0, filesize($favicon), 'favicon.ico must not be empty');

        $header = unpack('vreserved/vtype/vcount', (string) file_get_contents($favicon, false, null, 0, 6));

        $this->assertIsArray($header);
        $this->assertSame(0, $header['reserved']);
        $this->assertSame(1, $header['type'], 'favicon.ico must be an icon file');
        $this->assertGreaterThanOrEqual(1, $header['count']);

        $svg = (string) file_get_contents(public_path('icons/icon.svg'));

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('viewBox="0 0 512 512"', $svg);
    }

    #[Test]
    public function public_pages_include_pwa_head_metadata(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $this->assertPwaHead($response->getContent());
        $this->assertStringNotContainsString('serviceWorker', $response->getContent());
        $this->assertStringNotContainsString('sw.js', $response->getContent());
        $this->assertFileDoesNotExist(public_path('sw.js'));
    }

    #[Test]
    public function contact_page_includes_pwa_head_metadata(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();

        $this->assertPwaHead($response->getContent());
    }

    private function assertPwaHead(string $html): void
    {
        $manifestUrl = route('manifest');
        $themeColor = '#30140e';

        $this->assertStringContainsString('<link rel="manifest" href="'.$manifestUrl.'">', $html);
        $this->assertStringContainsString('<meta name="theme-color" content="'.$themeColor.'">', $html);
        $this->assertStringContainsString('<meta name="application-name" content="The Banquet">', $html);
        $this->assertStringContainsString('<meta name="mobile-web-app-capable" content="yes">', $html);
        $this->assertStringContainsString('<meta name="apple-mobile-web-app-capable" content="yes">', $html);
        $this->assertStringContainsString('<meta name="apple-mobile-web-app-title" content="The Banquet">', $html);
        $this->assertStringContainsString('<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">', $html);
        $this->assertStringContainsString('<link rel="icon" href="'.asset('favicon.ico').'" sizes="any">', $html);
        $this->assertStringContainsString('<link rel="icon" type="image/svg+xml" href="'.asset('icons/icon.svg').'">', $html);
        $this->assertStringContainsString('<link rel="apple-touch-icon" href="'.asset('icons/apple-touch-icon.png').'">', $html);
        $this->assertStringContainsString('name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"', $html);
    }
}
