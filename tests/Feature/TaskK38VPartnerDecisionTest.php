<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskK38VPartnerDecisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_config_and_en_hi_gu_catalogues_have_no_adani_partnership_claim(): void
    {
        $navRaw = var_export(config('navigation'), true);
        $this->assertStringNotContainsStringIgnoringCase('adani', $navRaw);

        foreach (['en', 'hi', 'gu'] as $locale) {
            $desc = trans('nav.descs.our_partners', [], $locale);
            $this->assertIsString($desc);
            $this->assertNotSame('', trim($desc));
            $this->assertStringNotContainsStringIgnoringCase('adani', $desc, "Locale {$locale} must not list Adani as a partner.");
            $this->assertStringContainsString('IFFCO', $desc);
            $this->assertStringContainsString('GSFC', $desc);
        }
    }

    public function test_public_pages_do_not_contain_adani_partnership_claims_in_en_hi_gu(): void
    {
        config(['app.demo_mode' => false, 'app.demo_admin_enabled' => false]);

        foreach (['en', 'hi', 'gu'] as $locale) {
            $this->get("/locale/{$locale}")->assertRedirect();

            foreach (['/', '/about', '/partner-network', '/partner-network/partners'] as $route) {
                $response = $this->get($route);
                $response->assertOk();
                $body = (string) $response->getContent();
                $this->assertStringContainsString("<html lang=\"{$locale}\"", $body, "Expected locale {$locale} on {$route}.");
                $this->assertStringNotContainsStringIgnoringCase(
                    'adani',
                    $body,
                    "Public route {$route} ({$locale}) must not claim Adani as a partner."
                );
            }
        }
    }

    public function test_partner_section_and_mobile_drawer_have_no_adani_even_in_demo_mode(): void
    {
        config(['app.demo_mode' => true, 'app.demo_admin_enabled' => false]);

        foreach (['en', 'hi', 'gu'] as $locale) {
            $this->get("/locale/{$locale}")->assertRedirect();
            $body = (string) $this->get('/partner-network')->assertOk()->getContent();
            $this->assertStringContainsString("<html lang=\"{$locale}\"", $body);

            $mainMatched = preg_match('/<main\b[^>]*>(.*?)<\/main>/si', $body, $mainMatch);
            $this->assertSame(1, $mainMatched, "Expected <main> element on /partner-network ({$locale}).");
            $this->assertStringNotContainsStringIgnoringCase('adani', $mainMatch[1]);

            $drawerMatched = preg_match('/id=["\']mobile-drawer["\'][^>]*>(.*?)<\/header>/si', $body, $drawerMatch);
            $this->assertSame(1, $drawerMatched, "Expected #mobile-drawer inside <header> on /partner-network ({$locale}).");
            $this->assertStringNotContainsStringIgnoringCase('adani', $drawerMatch[1]);
        }
    }

    public function test_navigation_config_is_cache_serializable(): void
    {
        $source = (string) file_get_contents(config_path('navigation.php'));
        $this->assertNotSame('', $source);
        foreach (['__(', 'trans(', 'app(', 'request('] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $source, "config/navigation.php must not contain {$forbidden}");
        }

        $config = config('navigation');
        $this->assertIsArray($config);
        $this->assertContainsOnlyScalarsAndArrays($config);
    }

    /**
     * @param  array<mixed>  $data
     */
    private function assertContainsOnlyScalarsAndArrays(array $data): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $this->assertContainsOnlyScalarsAndArrays($value);
            } else {
                $this->assertTrue(
                    is_scalar($value) || $value === null,
                    "Navigation config key '{$key}' must be scalar/null/array for config:cache."
                );
            }
        }
    }
}
