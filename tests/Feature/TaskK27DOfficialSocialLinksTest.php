<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskK27DOfficialSocialLinksTest extends TestCase
{
    use RefreshDatabase;

    private const LINKEDIN_URL = 'https://www.linkedin.com/company/nxtperson-private-limited/';

    private const INSTAGRAM_URL = 'https://www.instagram.com/nxtperson_pvt_ltd/';

    private const YOUTUBE_URL = 'https://www.youtube.com/@nxtpersontalks';

    public function test_footer_renders_official_company_social_links_and_hides_placeholders_across_locales(): void
    {
        foreach (['en', 'hi', 'gu'] as $locale) {
            app()->setLocale($locale);
            $response = $this->withSession(['locale' => $locale])->get('/');
            $response->assertOk();

            $content = $response->getContent();
            $this->assertIsString($content);

            $response->assertSee('href="'.self::LINKEDIN_URL.'"', false);
            $response->assertSee('href="'.self::INSTAGRAM_URL.'"', false);
            $response->assertSee('href="'.self::YOUTUBE_URL.'"', false);
            $response->assertSee('rel="noopener noreferrer"', false);
            $response->assertSee('target="_blank"', false);
            $response->assertSee('aria-label="'.__('site.footer.social_new_tab', ['brand' => 'NxTPerson Private Limited', 'network' => 'LinkedIn']).'"', false);
            $response->assertSee('aria-label="'.__('site.footer.social_new_tab', ['brand' => 'NxTPerson Private Limited', 'network' => 'Instagram']).'"', false);
            $response->assertSee('aria-label="'.__('site.footer.social_new_tab', ['brand' => 'NxTPerson Private Limited', 'network' => 'YouTube']).'"', false);

            $response->assertDontSee('Official social handles pending confirmation', false);
            $response->assertDontSee('Facebook (Official profile pending handle confirmation)', false);
            $response->assertDontSee('X / Twitter (Official profile pending handle confirmation)', false);
            $response->assertDontSee('YouTube (Official profile pending handle confirmation)', false);
        }
    }

    public function test_organization_json_ld_contains_only_official_company_profiles(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $response->assertSee('application/ld+json', false);
        $response->assertSee('"@context":"https://schema.org"', false);
        $this->assertMatchesRegularExpression(
            '/"sameAs":\["'.preg_quote(self::LINKEDIN_URL, '/').'","'.preg_quote(self::INSTAGRAM_URL, '/').'","'.preg_quote(self::YOUTUBE_URL, '/').'"\]/',
            (string) $response->getContent()
        );
    }

    public function test_about_page_preserves_individual_leadership_linkedin_profiles(): void
    {
        $response = $this->get('/about');
        $response->assertOk();

        $response->assertSee('https://www.linkedin.com/in/talatisnehal/', false);
        $response->assertSee('https://www.linkedin.com/in/karanbhatt1/', false);
        $response->assertSee('https://www.linkedin.com/in/dilkhushlabana13/', false);
        $response->assertSee('href="'.self::LINKEDIN_URL.'"', false);
        $response->assertSee('href="'.self::INSTAGRAM_URL.'"', false);
        $response->assertSee('href="'.self::YOUTUBE_URL.'"', false);
    }
}
