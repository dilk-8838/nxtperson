<?php

namespace Tests\Feature;

use App\Support\VerticalTheme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendBatchCThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_vertical_theme_resolver_maps_routes_and_dashboard_contexts(): void
    {
        $this->assertSame('corporate', VerticalTheme::meta(VerticalTheme::CORPORATE)['key']);
        $this->assertSame('#14532d', VerticalTheme::meta(VerticalTheme::AGRICULTURE)['theme_color']);
        $this->assertSame('#071426', VerticalTheme::meta(VerticalTheme::TECHNOLOGY)['theme_color']);
        $this->assertSame('#292524', VerticalTheme::meta(VerticalTheme::PACKAGING)['theme_color']);

        $this->assertSame('agriculture', VerticalTheme::forDashboardContext('farmer'));
        $this->assertSame('agriculture', VerticalTheme::forDashboardContext('fpo'));
        $this->assertSame('agriculture', VerticalTheme::forDashboardContext('supplier'));
        $this->assertSame('corporate', VerticalTheme::forDashboardContext('buyer'));
        $this->assertSame('corporate', VerticalTheme::forDashboardContext('finance'));
        $this->assertSame('corporate', VerticalTheme::forDashboardContext('admin'));
    }

    public function test_public_pages_render_correct_data_theme_and_visual_illustrations(): void
    {
        $expectations = [
            route('home') => ['theme' => 'corporate', 'color' => '#071f37'],
            route('services.agriculture') => ['theme' => 'agriculture', 'color' => '#14532d'],
            route('services.it-technology') => ['theme' => 'technology', 'color' => '#071426'],
            route('products.it') => ['theme' => 'technology', 'color' => '#071426'],
            route('services.food-packaging') => ['theme' => 'packaging', 'color' => '#292524'],
            route('products.food-packaging') => ['theme' => 'packaging', 'color' => '#292524'],
        ];

        foreach ($expectations as $url => $expected) {
            $res = $this->get($url);
            $res->assertOk();
            $html = $res->getContent();

            $this->assertStringContainsString('data-theme="'.$expected['theme'].'"', $html, "Missing data-theme on {$url}");
            $this->assertStringContainsString('<meta name="theme-color" content="'.$expected['color'].'">', $html, "Missing theme-color on {$url}");

            foreach (['â€”', 'â€¢', 'â†’'] as $bad) {
                $this->assertStringNotContainsString($bad, $html, "Mojibake detected on {$url}");
            }
        }

        // Homepage uses distinct vertical visuals (photorealistic WebP) and no unsupported packaging claims
        $home = $this->get(route('home'));
        $home->assertSee('images/hero/hero_field_panoramic.jpg', false);
        $home->assertSee('images/generated/hero-technology.webp', false);
        $home->assertSee('images/generated/hero-packaging.webp', false);
        $home->assertDontSee('biodegradable');
        $home->assertDontSee('food-safe');

        // IT hero uses midnight navy tech grid and photorealistic infrastructure image
        $this->get(route('services.it-technology'))
            ->assertSee('pattern-tech-grid', false)
            ->assertSee('images/generated/hero-technology.webp', false);

        // Packaging hero uses kraft studio composition and no unsupported claims
        $this->get(route('products.food-packaging'))
            ->assertSee('pattern-pack-kraft', false)
            ->assertDontSee('eco-friendly biodegradable');
    }
}
