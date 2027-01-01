<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class TaskK28ToK31VerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_k30_brand_config_and_public_display_text_use_nxtperson_casing(): void
    {
        $this->assertSame('NxTPerson Private Limited', config('brand.name'));
        $this->assertSame('NxTPerson', config('brand.short_name'));
        $this->assertSame('https://www.linkedin.com/company/nxtperson-private-limited/', config('brand.social.linkedin'));
        $this->assertSame('https://www.instagram.com/nxtperson_pvt_ltd/', config('brand.social.instagram'));

        foreach (['en', 'hi', 'gu'] as $locale) {
            app()->setLocale($locale);
            $response = $this->withSession(['locale' => $locale])->get('/');
            $response->assertOk();
            $response->assertSee('<meta property="og:site_name" content="NxTPerson Private Limited">', false);
            $response->assertSee('"name":"NxTPerson Private Limited"', false);
            $response->assertSee('NxTPerson Private Limited', false);
            $response->assertSee('href="'.config('brand.social.linkedin').'"', false);
            $response->assertSee('href="'.config('brand.social.instagram').'"', false);
        }
    }

    public function test_k30_about_page_preserves_individual_leadership_linkedin_profiles(): void
    {
        $response = $this->get('/about');
        $response->assertOk();
        $response->assertSee('NxTPerson Private Limited', false);
        $response->assertSee('https://www.linkedin.com/in/talatisnehal/', false);
        $response->assertSee('https://www.linkedin.com/in/karanbhatt1/', false);
        $response->assertSee('https://www.linkedin.com/in/dilkhushlabana13/', false);
    }

    public function test_k31_skeleton_component_renders_accessible_decorative_placeholders(): void
    {
        foreach (['card', 'kpi', 'row'] as $variant) {
            $html = Blade::render('<x-skeleton variant="'.$variant.'" />');
            $this->assertStringContainsString('aria-hidden="true"', $html);
            $this->assertStringContainsString('nxt-skeleton', $html);
        }
    }

    public function test_k31_shared_motion_css_and_js_contain_all_four_interactions_and_reduced_motion(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $js = (string) file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('--nxt-motion-menu', $css);
        $this->assertStringContainsString('.nxt-menu-panel', $css);
        $this->assertStringContainsString('.nxt-skeleton-handoff', $css);
        $this->assertStringContainsString('.nxt-spinner', $css);
        $this->assertStringContainsString('.nxt-elastic-x', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);

        $this->assertStringContainsString('initMenuToButton', $js);
        $this->assertStringContainsString('skeletonHandoff', $js);
        $this->assertStringContainsString('initButtonToProgress', $js);
        $this->assertStringContainsString('initElasticPull', $js);
        $this->assertStringContainsString('data-nxt-temp-submit-input', $js);
        $this->assertStringContainsString('pageshow', $js);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $js);
    }

    public function test_k28b_and_k29_scripts_and_vite_config_preserve_safety_guards(): void
    {
        $portable = (string) file_get_contents(base_path('scripts/verify-portable-release.ps1'));
        $preflight = (string) file_get_contents(base_path('scripts/final-preflight.ps1'));
        $vite = (string) file_get_contents(base_path('vite.config.js'));

        $this->assertStringContainsString('$env:SESSION_DRIVER = \'array\'', $portable);
        $this->assertStringContainsString('$env:CACHE_STORE = \'array\'', $portable);
        $this->assertStringContainsString('$env:DB_URL = \'\'', $portable);
        $this->assertStringContainsString('disposable_rehearsal.sqlite', $portable);
        $this->assertStringContainsString('$env:SESSION_DRIVER = \'array\'', $preflight);
        $this->assertStringNotContainsString('Instrument Sans', $vite);
    }
}
