<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MegaMenuNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_navigation_configuration_is_loaded_and_complete(): void
    {
        $items = config('navigation.items');
        $this->assertIsArray($items);
        $this->assertNotEmpty($items);

        $ids = array_column($items, 'id');
        $this->assertContains('home', $ids);
        $this->assertContains('solutions', $ids);
        $this->assertNotContains('farmer-services', $ids);
        $this->assertContains('marketplace', $ids);
        $this->assertContains('about-us', $ids);
        $this->assertCount(4, $ids);
    }

    public function test_all_mega_menu_destinations_resolve_with_ok_status(): void
    {
        // 4 Solutions Pillars & Overview
        $this->get(route('solutions.index'))->assertOk();
        $this->get(route('solutions.quality-grading'))->assertOk();
        $this->get(route('solutions.precision-agri'))->assertOk();
        $this->get(route('solutions.digital-farmer'))->assertOk();
        $this->get(route('solutions.marketplace'))->assertOk();

        // Farmer Services mega menu destinations
        $this->get(route('advisory.index'))->assertOk();
        $this->get(route('advisory.expert'))->assertOk()->assertSee('Connect with Senior Agronomists');
        $this->get(route('advisory.upload'))->assertOk()->assertSee('Upload Crop Disease Photo');
        $this->get(route('weather.index'))->assertOk();
        $this->get(route('weather.stations'))->assertOk()->assertSee('Gujarat Ground Weather Stations');
        $this->get(route('satellite.index'))->assertOk();
        $this->get(route('mandi.index'))->assertOk();

        // Marketplace mega menu destinations
        $this->get(route('marketplace.index'))->assertOk();
        $this->get(route('products.index'))->assertOk();
        $this->get(route('products.index', ['category' => 'seeds']))->assertOk();
        $this->get(route('manufacturers.index'))->assertOk()->assertSee('Manufacturers');
        $this->get(route('manufacturers.index', ['type' => 'seeds']))->assertOk();
        $this->get(route('distributors.index'))->assertOk();
        $this->get(route('distributors.index', ['search' => 'pincode']))->assertOk();

        // Ecosystem
        $this->get(route('ecosystem.index'))->assertOk();

        // General routes
        $this->get(route('home'))->assertOk();
        $this->get(route('about'))->assertOk();
    }

    public function test_all_eight_mandatory_crops_resolve_dedicated_profile_pages(): void
    {
        $crops = ['cotton', 'banana', 'potato', 'rice', 'grain', 'tomato', 'cauliflower', 'chilli'];

        foreach ($crops as $slug) {
            $response = $this->get(route('crops.show', ['slug' => $slug]));
            $response->assertOk();
            $response->assertSee('APMC Market Yard Rate');
            $response->assertSee('Optimal Conditions', false);
        }
    }

    public function test_mega_menu_html_contains_proper_aria_attributes_and_links(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        // Trigger buttons for mega menu items
        $response->assertSee('id="menu-btn-solutions"', false);
        $response->assertDontSee('id="menu-btn-farmer-services"', false);
        $response->assertSee('id="menu-btn-marketplace"', false);

        // Direct links
        $response->assertSee('id="nav-link-home"', false);
        $response->assertSee('id="nav-link-about-us"', false);

        // Header primary CTA (Sell Produce for default farmer persona)
        $response->assertSee('id="header-primary-cta"', false);
        $response->assertSee('Sell Produce', false);

        // ARIA attributes
        $response->assertSee('aria-haspopup="true"', false);
        $response->assertSee('aria-expanded="false"', false);

        // Mobile drawer and accordions
        $response->assertSee('id="mobile-drawer"', false);
        $response->assertSee('mobile-accordion-trigger', false);

        // Desktop and Mobile Auth Navigation Buttons
        $response->assertSee('id="nav-login-btn"', false);
        $response->assertSee('id="nav-register-btn"', false);
        $response->assertSee('id="mobile-drawer-login-btn"', false);
        $response->assertSee('id="mobile-drawer-register-btn"', false);
        $response->assertSee(route('login'), false);
        $response->assertSee(route('register'), false);
    }

    public function test_navigation_localization_across_english_hindi_and_gujarati(): void
    {
        // English
        $this->get('/locale/en')->assertRedirect();
        $this->assertEquals('en', session('locale'));
        $this->assertNotEmpty(__('messages.nav.farmer_services'));
        $this->assertNotEmpty(__('messages.nav.solutions'));

        // Hindi
        $this->get('/locale/hi')->assertRedirect();
        $this->assertEquals('hi', session('locale'));
        $this->assertEquals('किसान सेवाएं', __('messages.nav.farmer_services', [], 'hi'));

        // Gujarati
        $this->get('/locale/gu')->assertRedirect();
        $this->assertEquals('gu', session('locale'));
        $this->assertEquals('ખેડૂત સેવાઓ', __('messages.nav.farmer_services', [], 'gu'));
    }

    public function test_solutions_mega_menu_contains_integrated_farmer_services_columns_and_links(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        // Solutions mega menu panel exists
        $response->assertSee('id="mega-panel-solutions"', false);

        // Contains all farmer services routes within Solutions panel
        $response->assertSee(route('farmer.dashboard'), false);
        $response->assertSee(route('soil.index'), false);
        $response->assertSee(route('farmer.advisory'), false);
        $response->assertSee(route('farmer.charcha'), false);
        $response->assertSee(route('advisory.expert'), false);
        $response->assertSee(route('farmer.shop'), false);
        $response->assertSee(route('weather.index'), false);
        $response->assertSee(route('satellite.index'), false);
        $response->assertSee(route('mandi.index'), false);
        $response->assertSee(route('weather.stations'), false);
        $response->assertSee(route('crops.show', ['slug' => 'cotton']), false);
    }

    public function test_homepage_renders_about_us_section_immediately_after_hero(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        $content = $response->getContent();

        // Verify About Us section exists on homepage
        $this->assertStringContainsString('id="about-us"', $content);

        // Verify Hero appears before About Us
        $heroPos = strpos($content, 'AI-POWERED, CLIMATE-RESILIENT');
        $aboutPos = strpos($content, 'id="about-us"');
        $this->assertNotFalse($heroPos, 'Hero section not found');
        $this->assertNotFalse($aboutPos, 'About Us section not found');
        $this->assertLessThan($aboutPos, $heroPos, 'Hero must appear before About Us');

        // Verify About Us appears before the Marketplace split
        $marketPos = strpos($content, 'id="marketplace-split"');
        $this->assertNotFalse($marketPos, 'Marketplace section not found');
        $this->assertLessThan($marketPos, $aboutPos, 'About Us must appear before Marketplace split');

        // Verify About Us contains core corporate elements
        $response->assertSee(__('messages.about.hero_title'));
        $response->assertSee(__('messages.about.stat_crops_num'), false);
        $response->assertSee('farmer_story.webp', false);
    }

    public function test_login_and_register_routes_render_cleanly(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Login');
        $this->get(route('register'))->assertOk()->assertSee('Register');
    }

    public function test_homepage_renders_know_your_soil_section_under_farm_health_section(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        $content = $response->getContent();

        // 1. Verify Farm Health ("Understand Your Farm's Health") and Know Your Soil sections exist
        $this->assertStringContainsString('id="satellite-section"', $content);
        $this->assertStringContainsString('id="know-your-soil-section"', $content);

        // 2. Verify Know Your Soil section appears under the Farm Health section
        $farmHealthPos = strpos($content, 'id="satellite-section"');
        $soilPos = strpos($content, 'id="know-your-soil-section"');
        $this->assertNotFalse($farmHealthPos, 'Satellite Farm Health section not found');
        $this->assertNotFalse($soilPos, 'Know Your Soil section not found');
        $this->assertLessThan($soilPos, $farmHealthPos, 'Know Your Soil section must appear under Farm Health section');

        // 3. Verify cadastral soil sampling image is rendered
        $this->assertStringContainsString('soil_sampling_cadastral.jpg', $content);

        // 4. Verify "Know Your Soil" button exists and links to book an appointment
        $this->assertStringContainsString('id="home-know-your-soil-btn"', $content);
        $response->assertSee('Know Your Soil');
        $response->assertSee(route('soil.index', ['book' => 'true']), false);

        // 5. Verify the destination page resolves with OK status, renders cadastral image and contains booking modal
        $bookingResponse = $this->get(route('soil.index', ['book' => 'true']));
        $bookingResponse->assertOk();
        $bookingResponse->assertSee('soil_sampling_cadastral.jpg', false);
        $bookingResponse->assertSee('Book a Soil Testing Request');
        $bookingResponse->assertSee(route('soil.book'), false);
    }

    public function test_homepage_renders_satellite_land_mapping_section_below_know_your_soil_section(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        $content = $response->getContent();

        // 1. Verify Know Your Soil and Satellite Land Mapping sections exist
        $this->assertStringContainsString('id="know-your-soil-section"', $content);
        $this->assertStringContainsString('id="satellite-land-mapping-section"', $content);

        // 2. Verify Satellite Land Mapping section appears under Know Your Soil section
        $soilPos = strpos($content, 'id="know-your-soil-section"');
        $satelliteLandPos = strpos($content, 'id="satellite-land-mapping-section"');
        $this->assertNotFalse($soilPos, 'Know Your Soil section not found');
        $this->assertNotFalse($satelliteLandPos, 'Satellite Land Mapping section not found');
        $this->assertLessThan($satelliteLandPos, $soilPos, 'Satellite Land Mapping section must appear under Know Your Soil section');

        // 3. Verify satellite land mapping image is rendered
        $this->assertStringContainsString('satellite_land_mapping.jpg', $content);

        // 4. Verify "Satellite Land Mapping" button exists and links to satellite mapping page
        $this->assertStringContainsString('id="home-satellite-land-mapping-btn"', $content);
        $this->assertStringContainsString('Satellite Land Mapping', $content);
        $response->assertSee(route('satellite.index'), false);

        // 5. Verify the destination page resolves with OK status, contains interactive mapping workspace and correct satellite action buttons
        $satelliteResponse = $this->get(route('satellite.index'));
        $satelliteResponse->assertOk();
        $satelliteResponse->assertSee('Satellite Land Mapping');
        $satelliteResponse->assertSee('satellite-map');
        $satelliteResponse->assertSee('Download Satellite Mapping Report (PDF)');
        $satelliteResponse->assertSee('Request Satellite Land Mapping for New Parcel');
        $satelliteResponse->assertDontSee('Book Soil Test for this Parcel');
    }
}
