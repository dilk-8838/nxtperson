<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Ui002HomepageAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_corporate_homepage_content_order_and_cr001_cr002_cleanup(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        $html = $response->getContent();

        // CR-001: Removed Option A / Option D / Phase 1 & 2 comparison
        $this->assertStringNotContainsString('id="marketplace-split"', $html);
        $this->assertStringNotContainsString('Option A: Complete Agricultural B2B Marketplace', $html);
        $this->assertStringNotContainsString('Followed by Option D', $html);
        $this->assertStringNotContainsString('More Value. A Smarter Future', $html);

        // CR-002: Exact corporate order (Nav -> Verticals -> Stats -> Partner Ecosystem -> 5 Benefits -> Footer)
        $posNav = strpos($html, 'aria-label="Main Navigation"');
        $posVerticals = strpos($html, 'id="industry-verticals"');
        $posStats = strpos($html, 'Projects in 5 Industries');
        $posPartners = strpos($html, 'id="partner-ecosystem"');
        $posBenefits = strpos($html, 'Better Market Access');
        $posFooter = strpos($html, '<footer');

        $this->assertNotFalse($posNav);
        $this->assertNotFalse($posVerticals);
        $this->assertNotFalse($posStats);
        $this->assertNotFalse($posPartners);
        $this->assertNotFalse($posBenefits);
        $this->assertNotFalse($posFooter);

        $this->assertLessThan($posVerticals, $posNav);
        $this->assertLessThan($posStats, $posVerticals);
        $this->assertLessThan($posPartners, $posStats);
        $this->assertLessThan($posBenefits, $posPartners);
        $this->assertLessThan($posFooter, $posBenefits);
    }

    public function test_authenticated_users_retain_account_controls_on_homepage_and_escape_fix_present(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $response = $this->actingAs($farmer)->get(route('home'));
        $response->assertOk();

        $response->assertSee('id="nav-account-dropdown"', false);
        $response->assertSee('id="nav-my-dashboard-link"', false);
        $response->assertSee('id="nav-logout-btn"', false);

        // AUD-018: Mobile drawer Escape-key boolean fix (forceState without inversion)
        $response->assertSee('const isOpen = forceState !== undefined ? forceState : mobileDrawer.classList.contains(\'hidden\');', false);
    }

    public function test_all_three_vertical_overview_routes_and_language_switching_work(): void
    {
        foreach ([route('services.agriculture'), route('services.it-technology'), route('services.food-packaging')] as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $res->assertSee('id="nav-login-btn"', false);
            $res->assertSee('id="nav-register-btn"', false);
            $res->assertSee('id="header-primary-cta"', false);
        }

        // Trilingual nav labels on homepage
        foreach (['en' => 'Products', 'hi' => 'उत्पाद', 'gu' => 'ઉત્પાદનો'] as $locale => $productsLabel) {
            $this->withSession(['locale' => $locale])->get(route('home'))
                ->assertOk()
                ->assertSee($productsLabel);
        }
    }

    public function test_rendered_pages_and_relocated_partials_have_no_comment_artifacts_or_mojibake(): void
    {
        $routes = [
            route('home'),
            route('services.agriculture'),
            route('services.agriculture.farmer'),
            route('services.it-technology'),
            route('services.food-packaging'),
        ];

        $badTokens = ['â€”', 'â€¢', 'â†’', 'â€“', 'Â°'];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $html = $response->getContent();
            $visibleHtml = (string) preg_replace('/<!--[\s\S]*?-->/', '', $html);

            $this->assertStringNotContainsString('===============================', $visibleHtml, "Visible comment artifact found on {$url}");
            $this->assertStringNotContainsString('-->', $visibleHtml, "Unpaired HTML comment closing token found on {$url}");

            foreach ($badTokens as $token) {
                $this->assertStringNotContainsString($token, $html, "Unexpected artifact [{$token}] found on {$url}");
            }
        }

        // Verify relocated partials are clean UTF-8 without broken comment separators
        $aboutPartial = view('partials.relocated.about-story-content')->render();
        $aboutVisible = (string) preg_replace('/<!--[\s\S]*?-->/', '', $aboutPartial);
        $this->assertStringNotContainsString('===============================', $aboutVisible);
        $this->assertStringNotContainsString('-->', $aboutVisible);
        $this->assertStringNotContainsString('â€”', $aboutPartial);

        $farmerPartialRaw = file_get_contents(resource_path('views/partials/relocated/farmer-tools-content.blade.php'));
        $this->assertIsString($farmerPartialRaw);
        $this->assertTrue(mb_check_encoding($farmerPartialRaw, 'UTF-8'));
        $this->assertStringContainsString('કપાસ', $farmerPartialRaw);
        $this->assertStringContainsString('कपास', $farmerPartialRaw);
        foreach ($badTokens as $token) {
            $this->assertStringNotContainsString($token, $farmerPartialRaw);
        }
    }
}
