<?php

namespace Tests\Feature;

use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SecurityDownloadAppAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * 1. Service Worker Precache Security:
     * Must never pre-cache dynamic HTML or '/' to prevent CSRF staleness and cross-user data leakage.
     */
    public function test_service_worker_does_not_precache_homepage_or_dynamic_html(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);

        $swContent = file_get_contents($swPath);

        // Ensure '/' is NOT in PRECACHE_ASSETS
        preg_match('/const PRECACHE_ASSETS = \[(.*?)\];/s', $swContent, $matches);
        $this->assertNotEmpty($matches);
        $this->assertDoesNotMatchRegularExpression("/['\"]\/['\"]/", $matches[1], 'PRECACHE_ASSETS array must NOT contain root homepage /');

        // Ensure offline.html and static manifest/icons are present
        $this->assertStringContainsString('/offline.html', $swContent);
        $this->assertStringContainsString('/manifest.json', $swContent);
        $this->assertStringContainsString('/images/icon-192.png', $swContent);
        $this->assertStringContainsString('/images/icon-512.png', $swContent);
    }

    /**
     * 2. Service Worker Bypass of Sensitive Endpoints:
     * Must explicitly bypass evidence streaming, notifications, and private dashboards.
     */
    public function test_service_worker_strictly_excludes_evidence_and_notification_routes(): void
    {
        $swContent = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString('ratings\\/evidence', $swContent);
        $this->assertStringContainsString('delivery-evidence', $swContent);
        $this->assertStringContainsString('notifications', $swContent);
        $this->assertStringContainsString('admin', $swContent);
        $this->assertStringContainsString('orders', $swContent);
        $this->assertStringContainsString('login', $swContent);
        $this->assertStringContainsString('logout', $swContent);
    }

    /**
     * 3. PWA Manifest Integrity:
     * start_url must be '/' and icons must exist with matching physical square dimensions.
     */
    public function test_manifest_has_safe_start_url_and_valid_square_icons(): void
    {
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode(file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertEquals('/', $manifest['start_url'], 'PWA start_url must be / and not /download-app');
        $this->assertEquals('standalone', $manifest['display']);

        // Check icons
        $this->assertNotEmpty($manifest['icons']);
        foreach ($manifest['icons'] as $icon) {
            $iconPath = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($iconPath);

            $imgSize = getimagesize($iconPath);
            $this->assertNotEmpty($imgSize);
            $this->assertEquals($imgSize[0], $imgSize[1], "Icon {$icon['src']} must be square.");

            if ($icon['sizes'] === '192x192') {
                $this->assertEquals(192, $imgSize[0]);
                $this->assertEquals(192, $imgSize[1]);
            } elseif ($icon['sizes'] === '512x512') {
                $this->assertEquals(512, $imgSize[0]);
                $this->assertEquals(512, $imgSize[1]);
            }
        }
    }

    /**
     * 4. Download Controller URL Sanitization:
     * Must reject javascript:, data:, and insecure external schemes.
     */
    public function test_download_controller_filters_malicious_distribution_urls(): void
    {
        config([
            'download.android.apk_url' => 'javascript:alert("pwned_apk")',
            'download.android.play_store_url' => 'data:text/html,<script>alert(1)</script>',
            'download.ios.app_store_url' => 'javascript:alert("pwned_ios")',
            'download.qr.target_url' => 'javascript:alert("pwned_qr")',
        ]);

        $response = $this->get(route('download-app'));
        $response->assertOk();

        // Ensure malicious schemes are completely absent from HTML output
        $content = $response->getContent();
        $this->assertStringNotContainsString('javascript:alert', $content);
        $this->assertStringNotContainsString('data:text/html', $content);
        $this->assertStringNotContainsString('pwned_apk', $content);
        $this->assertStringNotContainsString('pwned_ios', $content);
        $this->assertStringNotContainsString('pwned_qr', $content);
    }

    /**
     * 5. Download Page Copy Button Security:
     * Must not use inline onclick string interpolation (prevents DOM XSS / attribute breakout).
     */
    public function test_download_page_does_not_contain_inline_onclick_string_interpolation(): void
    {
        config([
            'download.qr.target_url' => "https://nxtperson.com/download-app?test=quote'breakout",
        ]);

        $response = $this->get(route('download-app'));
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString("onclick=\"copyDestinationUrl('", $content);
        $this->assertStringContainsString('data-copy-url=', $content);
    }

    /**
     * 6. QR Code Service Security, Capacity, and Color Sanitization:
     */
    public function test_qr_code_service_enforces_bounds_and_sanitizes_colors(): void
    {
        $service = new QrCodeService;

        // Valid V3 URL (short)
        $svgV3 = $service->generateSvg('https://nxtperson.com', 200, '#0c365b', '#ffffff');
        $this->assertStringStartsWith('<svg', $svgV3);
        $this->assertStringContainsString('viewBox="0 0 37 37"', $svgV3); // 29 + 8 quiet zone

        // Valid V4 URL (medium)
        $svgV4 = $service->generateSvg('https://nxtperson.com/download-app?ref=farmer_gujarat_2026', 220);
        $this->assertStringStartsWith('<svg', $svgV4);
        $this->assertStringContainsString('viewBox="0 0 41 41"', $svgV4); // 33 + 8 quiet zone

        // Valid V5 URL (long, up to 106 bytes)
        $longUrl = 'https://nxtperson.com/download-app?utm_source=advisory_portal&utm_medium=banner&utm_campaign=summer_2026';
        $this->assertLessThanOrEqual(106, strlen($longUrl));
        $this->assertGreaterThan(78, strlen($longUrl));

        $svgV5 = $service->generateSvg($longUrl, 240);
        $this->assertStringStartsWith('<svg', $svgV5);
        $this->assertStringContainsString('viewBox="0 0 45 45"', $svgV5); // 37 + 8 quiet zone

        // Empty string must throw InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        $service->generateSvg('');
    }

    /**
     * 7. QR Code Service Oversized Payload Rejection:
     */
    public function test_qr_code_service_rejects_oversized_payloads_above_capacity(): void
    {
        $service = new QrCodeService;
        $oversizedUrl = 'https://nxtperson.com/download-app?utm_source='.str_repeat('a', 120);

        $this->expectException(InvalidArgumentException::class);
        $service->generateSvg($oversizedUrl);
    }

    /**
     * 8. QR Code Color Sanitization (Prevents SVG XML / attribute injection):
     */
    public function test_qr_code_service_sanitizes_malicious_color_inputs(): void
    {
        $service = new QrCodeService;
        $maliciousDark = 'red" onmouseover="alert(1)"';
        $maliciousLight = 'white"><script>alert(2)</script>';

        $svg = $service->generateSvg('https://nxtperson.com/test', 200, $maliciousDark, $maliciousLight);

        // Malicious attributes must be rejected and replaced with safe defaults
        $this->assertStringNotContainsString('onmouseover="alert(1)"', $svg);
        $this->assertStringNotContainsString('<script>alert(2)</script>', $svg);
        $this->assertStringContainsString('#0c365b', $svg);
        $this->assertStringContainsString('#ffffff', $svg);
    }

    /**
     * 9. Offline Fallback Page Security:
     * Must be static, unauthenticated, and free of CSRF meta tags.
     */
    public function test_offline_fallback_page_is_static_and_unauthenticated(): void
    {
        $offlinePath = public_path('offline.html');
        $this->assertFileExists($offlinePath);

        $content = file_get_contents($offlinePath);
        $this->assertStringNotContainsString('csrf-token', $content);
        $this->assertStringNotContainsString('session', $content);
        $this->assertStringContainsString("You're Currently Offline", $content);
        $this->assertStringContainsString('window.location.reload()', $content);
    }

    /**
     * 10. Local APK Path Traversal and Directory Confinement:
     * Local APK paths must not escape /storage/downloads or /downloads, blocking traversal and encoded bypasses.
     */
    public function test_download_controller_strictly_confines_local_apk_paths_and_blocks_traversal(): void
    {
        // Traversal attempts
        $traversalPayloads = [
            '/storage/downloads/../../etc/passwd.apk',
            '/storage/downloads/%2e%2e/secret.apk',
            '/storage/downloads/%252e%252e/double_encoded.apk',
            '/storage/downloads\\..\\windows.apk',
            '/var/www/unauthorized.apk',
            '/etc/shadow.apk',
            '//evil.com/malware.apk',
            'http://insecure-http.com/app.apk',
        ];

        foreach ($traversalPayloads as $payload) {
            config(['download.android.apk_url' => $payload]);
            $response = $this->get(route('download-app'));
            $response->assertOk();
            $this->assertStringNotContainsString($payload, $response->getContent(), "Malicious payload {$payload} must be rejected.");
        }

        // Legitimate local APK
        config(['download.android.apk_url' => '/storage/downloads/nxtperson-release.apk']);
        $responseValidLocal = $this->get(route('download-app'));
        $responseValidLocal->assertOk();
        $this->assertStringContainsString('/storage/downloads/nxtperson-release.apk', $responseValidLocal->getContent());

        // Legitimate external HTTPS APK
        config(['download.android.apk_url' => 'https://cdn.nxtperson.com/downloads/nxtperson-release.apk']);
        $responseValidHttps = $this->get(route('download-app'));
        $responseValidHttps->assertOk();
        $this->assertStringContainsString('https://cdn.nxtperson.com/downloads/nxtperson-release.apk', $responseValidHttps->getContent());
        $this->assertStringContainsString('rel="noopener noreferrer"', $responseValidHttps->getContent());
    }

    /**
     * 11. Missing APK Configuration Does Not Produce Broken Buttons:
     */
    public function test_missing_apk_url_does_not_render_broken_download_button(): void
    {
        config(['download.android.apk_url' => null]);

        $response = $this->get(route('download-app'));
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('Download Official APK', $content);
        $this->assertStringContainsString('Install Android Web App', $content);
    }

    /**
     * 12. Multi-User Session Isolation & CSRF Token Rotation:
     */
    public function test_session_isolation_and_no_csrf_or_identity_leakage_across_sessions(): void
    {
        // 1. Session as Farmer
        $this->post(route('demo.switch-role'), ['role' => 'farmer'])->assertRedirect();
        $farmerResponse = $this->get(route('home'));
        $farmerResponse->assertOk();
        $this->assertStringContainsString('Farmer', $farmerResponse->getContent());

        // Extract Farmer CSRF token
        preg_match('/<meta name="csrf-token" content="([^"]+)"/', $farmerResponse->getContent(), $farmerCsrf);
        $this->assertNotEmpty($farmerCsrf[1]);

        // 2. Switch to Buyer in new session
        $this->flushSession();
        $this->post(route('demo.switch-role'), ['role' => 'buyer'])->assertRedirect();
        $buyerResponse = $this->get(route('home'));
        $buyerResponse->assertOk();
        $this->assertStringContainsString('Buyer', $buyerResponse->getContent());

        // Extract Buyer CSRF token
        preg_match('/<meta name="csrf-token" content="([^"]+)"/', $buyerResponse->getContent(), $buyerCsrf);
        $this->assertNotEmpty($buyerCsrf[1]);

        // Verify tokens are isolated and different
        $this->assertNotEquals($farmerCsrf[1], $buyerCsrf[1], 'CSRF tokens must rotate between independent user sessions.');
    }
}
