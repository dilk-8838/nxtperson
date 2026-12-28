<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendBatchDCarouselAndImageryTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_exact_four_slide_carousel_in_required_order_with_accessibility_controls(): void
    {
        $res = $this->get(route('home'));
        $res->assertOk();
        $html = $res->getContent();

        // Exactly 4 slides and 4 tabs
        $this->assertSame(4, preg_match_all('/<article\b[^>]*data-slide-index="/', $html));
        $this->assertSame(4, preg_match_all('/<button\b[^>]*data-tab-index="/', $html));

        // Exact tab order
        $posAgri = strpos($html, 'id="hero-tab-agriculture"');
        $posTech = strpos($html, 'id="hero-tab-technology"');
        $posPack = strpos($html, 'id="hero-tab-packaging"');
        $posCollab = strpos($html, 'id="hero-tab-collaborate"');
        $this->assertNotFalse($posAgri);
        $this->assertNotFalse($posTech);
        $this->assertNotFalse($posPack);
        $this->assertNotFalse($posCollab);
        $this->assertTrue($posTech < $posAgri && $posAgri < $posPack && $posPack < $posCollab, 'Carousel tabs must be in order: Technology, Agriculture, Packaging, Collaborate (CF-005)');

        // Exact headlines and CTA destinations
        $res->assertSee('From Farm to Market.');
        $res->assertSee('Technology That Moves Business Forward.');
        $res->assertSee('Packaging for Everyday Business.');
        $res->assertSee("Let's Build Something Together.");
        $res->assertSee(route('services.agriculture'), false);
        $res->assertSee(route('services.it-technology'), false);
        $res->assertSee(route('services.food-packaging'), false);
        $res->assertSee(route('partner-network.index'), false);
        $res->assertSee(route('contact.index'), false);

        // Accessibility & interaction controls + D-01 3.5s timing + F-01 passive hover fix
        $res->assertSee('data-interval="3500"', false);
        $res->assertSee('duration-500', false);
        $res->assertSee('preloadSlideImage', false);
        $res->assertSee('id="hero-controls-bar"', false);
        $res->assertSee('id="hero-carousel-toggle"', false);
        $res->assertSee('aria-label="Pause slideshow"', false);
        $res->assertSee('prefers-reduced-motion: reduce', false);
        $res->assertSee('visibilitychange', false);
        $res->assertDontSee("root.addEventListener('mouseenter'", false);

        // Real generated WebP photography referenced (all 12 assets exist)
        foreach ([
            'hero-agriculture.webp', 'hero-technology.webp', 'hero-packaging.webp', 'hero-collaboration.webp',
            'tech-cctv.webp', 'tech-pos.webp', 'tech-firewall.webp', 'tech-led.webp',
            'pack-bagasse.webp', 'pack-paper.webp', 'pack-aluminium.webp', 'pack-disposables.webp',
        ] as $file) {
            $this->assertFileExists(public_path("images/generated/{$file}"));
        }
        foreach (['hero-agriculture.webp', 'hero-technology.webp', 'hero-packaging.webp', 'hero-collaboration.webp'] as $file) {
            $res->assertSee("images/generated/{$file}", false);
        }

        // No mojibake or unsupported claims
        foreach (['â€”', 'â€¢', 'â†’', 'biodegradable', 'food-safe'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html, "Forbidden token [{$forbidden}] found on homepage");
        }
    }

    public function test_vertical_pages_and_it_products_integrate_real_photography_and_vertical_themes(): void
    {
        $this->assertFileExists(public_path('images/generated/tech-cctv.webp'));
        $this->assertFileExists(public_path('images/generated/tech-pos.webp'));

        $this->get(route('products.it'))
            ->assertOk()
            ->assertSee('data-theme="technology"', false)
            ->assertSee('images/generated/tech-cctv.webp', false)
            ->assertSee('images/generated/tech-pos.webp', false)
            ->assertSee('images/generated/tech-firewall.webp', false)
            ->assertSee('images/generated/tech-led.webp', false);

        $this->get(route('products.food-packaging'))
            ->assertOk()
            ->assertSee('data-theme="packaging"', false)
            ->assertSee('images/generated/pack-bagasse.webp', false)
            ->assertSee('images/generated/pack-paper.webp', false)
            ->assertSee('images/generated/pack-aluminium.webp', false)
            ->assertSee('images/generated/pack-disposables.webp', false)
            ->assertDontSee('Biodegradable')
            ->assertDontSee('Food Grade')
            ->assertDontSee('Eco-friendly');

        foreach ([
            route('services.agriculture.farmer'),
            route('services.agriculture.agripreneur'),
            route('services.agriculture.institutional-buyers'),
        ] as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $res->assertSee('data-theme="agriculture"', false);
            $res->assertSee('pattern-agri-contours', false);
        }

        // F-02: /soil-testing redirects cleanly (301) to canonical /services/know-your-soil (200)
        $this->get('/soil-testing')
            ->assertStatus(301)
            ->assertRedirect('/services/know-your-soil');
        $this->get(route('soil.index'))
            ->assertOk()
            ->assertSee('data-theme="agriculture"', false);
    }
}
