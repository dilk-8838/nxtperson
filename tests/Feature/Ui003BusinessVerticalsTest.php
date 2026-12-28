<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Ui003BusinessVerticalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_vertical_overviews_have_continuous_footer_and_catalogue_cta(): void
    {
        $routes = [
            route('services.agriculture'),
            route('services.it-technology'),
            route('services.food-packaging'),
        ];

        $badTokens = [
            'â€”', 'â€¢', 'â†’', 'â€“', 'Â°',
            'Architectural Prototype',
            'Interactive Demo Live',
            'Planned Roadmap Capability',
            '99.9% uptime',
            '100% biodegradable',
        ];

        foreach ($routes as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $html = $res->getContent();
            $visible = (string) preg_replace('/<!--[\s\S]*?-->/', '', $html);

            // UI-002B-01: Footer on vertical pages must NOT have mt-20 white gap
            $this->assertMatchesRegularExpression('/<footer[^>]*class="[^"]*"/', $html);
            preg_match('/<footer[^>]*class="([^"]*)"/', $html, $m);
            $this->assertStringNotContainsString('mt-20', $m[1] ?? '', "Footer on {$url} must omit mt-20");

            // Shared Download Catalogue CTA
            $this->assertStringContainsString('Download Catalogue', $html);
            $this->assertStringContainsString(route('products.catalogue'), $html);

            // Internal actions visible on vertical pages (CR-003)
            $this->assertStringContainsString('id="nav-login-btn"', $html);
            $this->assertStringContainsString('id="nav-register-btn"', $html);

            // Zero visible comment artifacts & zero mojibake / dev jargon
            $this->assertStringNotContainsString('===============================', $visible);
            $this->assertStringNotContainsString('-->', $visible);
            foreach ($badTokens as $token) {
                $this->assertStringNotContainsString($token, $visible, "Forbidden token [{$token}] found on {$url}");
            }
        }

        // Unrelated page (homepage) preserves default mt-20 footer spacing
        $homeHtml = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/<footer[^>]*class="([^"]*)"/', $homeHtml, $hm);
        $this->assertStringContainsString('mt-20', $hm[1] ?? '');
    }

    public function test_agriculture_overview_links_all_nine_capabilities(): void
    {
        $res = $this->get(route('services.agriculture'));
        $res->assertOk();

        foreach ([
            route('services.agriculture.farmer'),
            route('services.agriculture.agripreneur'),
            route('services.agriculture.institutional-buyers'),
            route('suppliers.directory'),
            route('products.index'),
            route('marketplace.index'),
            route('partner-network.centres'),
            route('mandi.index'),
            route('soil.index'),
        ] as $link) {
            $res->assertSee($link, false);
        }
    }

    public function test_farmer_services_integrates_relocated_tools_cleanly(): void
    {
        $res = $this->get(route('services.agriculture.farmer'));
        $res->assertOk();
        $html = $res->getContent();
        $visible = (string) preg_replace('/<!--[\s\S]*?-->/', '', $html);

        $this->assertStringContainsString('id="farmer-services-suite"', $html);
        $this->assertStringContainsString('Soil Testing', $html);
        $this->assertStringContainsString('Mandi Rates & Market Linkages', $html);
        $this->assertStringNotContainsString('===============================', $visible);
        $this->assertStringNotContainsString('â€”', $html);
        $this->assertStringNotContainsString('â€¢', $html);
        $this->assertStringNotContainsString('â†’', $html);
    }

    public function test_it_and_packaging_overviews_link_existing_products_and_categories(): void
    {
        $it = $this->get(route('services.it-technology'));
        $it->assertOk();
        $it->assertSee('IT Consulting &amp; Digital Transformation', false);
        $it->assertSee('Customised ERP &amp; Software Development', false);
        $it->assertSee(route('products.it').'#cctv', false);
        $it->assertSee(route('products.it').'#pos', false);
        $it->assertSee(route('products.it').'#firewall', false);
        $it->assertSee(route('products.it').'#led', false);

        $pkg = $this->get(route('services.food-packaging'));
        $pkg->assertOk();
        $pkg->assertSee('Eco-Friendly Bagasse Tableware');
        $pkg->assertSee('Paper Food Packaging Solutions');
        $pkg->assertSee('Aluminium Foil Containers &amp; Rolls', false);
        $pkg->assertSee('Commercial Disposable Products');
        $pkg->assertSee(route('products.food-packaging').'#bagasse', false);
        $pkg->assertSee(route('products.food-packaging').'#paper', false);
        $pkg->assertSee(route('products.food-packaging').'#aluminium', false);
        $pkg->assertSee(route('products.food-packaging').'#plastic', false);
    }
}
