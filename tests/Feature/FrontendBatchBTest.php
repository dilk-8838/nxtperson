<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendBatchBTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_integrates_story_once_and_has_accessible_three_vertical_tabs_with_no_js_fallback(): void
    {
        $res = $this->get(route('about'));
        $res->assertOk();
        $html = $res->getContent();

        // Relocated story integrated exactly once
        $this->assertSame(1, substr_count($html, 'id="about-us"'));

        // Accessible WAI-ARIA tablist + 3 tabs + 3 panels (match rendered HTML elements, not JS selector strings)
        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertSame(3, preg_match_all('/<button\b[^>]*role="tab"/', $html));
        $this->assertSame(3, preg_match_all('/<div\b[^>]*role="tabpanel"/', $html));
        $this->assertStringContainsString('ArrowRight', $html);
        $this->assertStringContainsString('ArrowLeft', $html);

        // No-JS fallback: raw HTML tabpanels are NOT pre-hidden with the hidden attribute
        $this->assertDoesNotMatchRegularExpression('/role="tabpanel"[^>]*\bhidden\b/', $html);

        // 6 distinct challenges per vertical (18 total inside #about-problem-tabs)
        $tabsStart = strpos($html, 'id="about-problem-tabs"');
        $this->assertNotFalse($tabsStart);
        $tabsSlice = substr($html, $tabsStart);
        $this->assertSame(18, substr_count($tabsSlice, '<h4 class="text-sm font-bold text-[#0c365b]">'));

        // Unsupported statistics removed
        $this->assertStringNotContainsString('Over 86%', $html);
        $this->assertStringNotContainsString('90,000', $html);
    }

    public function test_about_page_three_vertical_carousel_is_independent_and_accessible(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="about-vertical-slider"'));
        $this->assertSame(3, preg_match_all('/data-about-slide="\d+"/', $html));
        $this->assertSame(3, preg_match_all('/data-about-dot="\d+"/', $html));
        $this->assertStringContainsString('role="group" aria-label="Choose business vertical slide"', $html);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
        $this->assertStringContainsString('ArrowRight', $html);
        $this->assertStringContainsString('ArrowLeft', $html);

        // Verify unique HTML id attributes inside the carousel figure
        $start = strpos($html, 'id="about-vertical-slider"');
        $end = strpos($html, '</figure>', $start);
        $figureHtml = substr($html, $start, $end - $start);
        preg_match_all('/\bid="([^"]+)"/', $figureHtml, $matches);
        $this->assertSame(count($matches[1]), count(array_unique($matches[1])));
    }

    public function test_shared_footer_industry_verticals_column_has_exactly_four_links(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $colStart = strpos($html, '<span>Industry Verticals</span>');
        $this->assertNotFalse($colStart);
        $ulStart = strpos($html, '<ul', $colStart);
        $ulEnd = strpos($html, '</ul>', $ulStart);
        $ulHtml = substr($html, $ulStart, $ulEnd - $ulStart);

        $this->assertSame(4, substr_count($ulHtml, '<li'));
        $this->assertStringContainsString(route('services.agriculture'), $ulHtml);
        $this->assertStringContainsString(route('services.it-technology'), $ulHtml);
        $this->assertStringContainsString(route('services.food-packaging'), $ulHtml);
        $this->assertStringContainsString(route('products.catalogue'), $ulHtml);
    }

    public function test_remaining_public_pages_render_cleanly_without_mojibake_or_unsupported_claims(): void
    {
        $urls = [
            route('services.agriculture.agripreneur'),
            route('services.agriculture.institutional-buyers'),
            route('products.it'),
            route('products.food-packaging'),
            route('partner-network.index'),
            route('media.index'),
            route('careers.index'),
            route('contact.index'),
            route('login'),
            route('register'),
            route('solutions.quality-grading'),
        ];

        $badTokens = ['â€”', 'â€¢', 'â†’', 'â€“', 'Â°', '99.9% uptime', '100% biodegradable', '90,000 Cr'];

        foreach ($urls as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $html = $res->getContent();
            $visible = (string) preg_replace('/<!--[\s\S]*?-->/', '', $html);
            $this->assertStringNotContainsString('===============================', $visible, "Comment artifact on {$url}");
            $this->assertStringNotContainsString('-->', $visible, "Unpaired comment on {$url}");
            foreach ($badTokens as $token) {
                $this->assertStringNotContainsString($token, $visible, "Forbidden token [{$token}] on {$url}");
            }
        }

        // Reduced motion CSS present
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }
}
