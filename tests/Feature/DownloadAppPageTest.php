<?php

namespace Tests\Feature;

use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DownloadAppPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * 1. Public Accessibility & Content Verification
     */
    public function test_download_app_page_loads_successfully_for_guests(): void
    {
        $response = $this->get(route('download-app'));

        $response->assertOk();
        $response->assertSee('Download NxtPerson App | NxtPerson Agritech');
        $response->assertSee('Your Agriculture Marketplace.');
        $response->assertSee('Now in Your Pocket.');
        $response->assertSee('Choose How You Want to Use NxtPerson');
        $response->assertSee('Everything You Need, One App');
        $response->assertSee('How to Get Started in 3 Simple Steps');
        $response->assertSee('Get NxtPerson on Your Phone');
        $response->assertSee('Frequently Asked Questions');

        // Check All 3 Distribution Options
        $response->assertSee('Android Smartphone');
        $response->assertSee('iPhone &amp; iPad', false);
        $response->assertSee('Install as Web App');

        // Check 6 Authentic Features
        $response->assertSee('Browse Agricultural Products');
        $response->assertSee('Buy &amp; Sell Farm-Gate Produce', false);
        $response->assertSee('Track Orders &amp; Escrow Payments', false);
        $response->assertSee('Real-Time APMC Mandi Rates');
        $response->assertSee('Expert Agronomic Advisory');
        $response->assertSee('Multi-Stakeholder Account Hub');

        // Check QR Code SVG Presence
        $response->assertSee('<svg', false);
        $response->assertSee('shape-rendering="crispEdges"', false);

        // Check FAQ questions
        $response->assertSee('Is NxtPerson free to download and use?');
        $response->assertSee('Can I use NxtPerson without installing the app?');
        $response->assertSee('How do I install NxtPerson on Android?');
        $response->assertSee('How do I add NxtPerson to my iPhone home screen?');
    }

    /**
     * 2. Navigation & Footer Integration
     */
    public function test_navigation_and_footer_contain_download_app_links(): void
    {
        $homeResponse = $this->get(route('home'));

        $homeResponse->assertOk();
        $homeResponse->assertSee(route('download-app'));
        $homeResponse->assertSee('Download App');
        $homeResponse->assertSee('Download Our App');
    }

    /**
     * 3. PWA Manifest & Service Worker Delivery
     */
    public function test_manifest_and_service_worker_are_accessible(): void
    {
        // Manifest
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifestContent = json_decode(file_get_contents($manifestPath), true);
        $this->assertIsArray($manifestContent);
        $this->assertEquals('NxtPerson Agritech', $manifestContent['name']);
        $this->assertEquals('standalone', $manifestContent['display']);
        $this->assertNotEmpty($manifestContent['icons']);

        // Service Worker
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);
        $this->assertStringContainsString('NxtPerson Agritech Service Worker', file_get_contents($swPath));
    }

    /**
     * 4. QR Code Generator Service
     */
    public function test_qr_code_generator_service_produces_valid_svg(): void
    {
        $service = new QrCodeService;
        $svg = $service->generateSvg('https://nxtperson.com/download-app', 240);

        $this->assertNotEmpty($svg);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringEndsWith('</svg>', $svg);
        $this->assertStringContainsString('viewBox="0 0 37 37"', $svg);
        $this->assertStringContainsString('#0c365b', $svg);
        $this->assertStringContainsString('crispEdges', $svg);
    }

    /**
     * 5. Configuration Integrity
     */
    public function test_download_configuration_is_loaded_properly(): void
    {
        $config = config('download');

        $this->assertIsArray($config);
        $this->assertArrayHasKey('android', $config);
        $this->assertArrayHasKey('ios', $config);
        $this->assertArrayHasKey('pwa', $config);
        $this->assertArrayHasKey('qr', $config);
        $this->assertTrue($config['pwa']['enabled']);
    }
}
