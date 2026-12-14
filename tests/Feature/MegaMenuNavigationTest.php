<?php

namespace Tests\Feature;

use App\Models\User;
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
        $this->assertContains('about-us', $ids);
        $this->assertContains('industry-service', $ids);
        $this->assertContains('products', $ids);
        $this->assertContains('partner-network', $ids);
        $this->assertContains('media', $ids);
        $this->assertContains('career', $ids);
        $this->assertContains('contact-us', $ids);
        $this->assertCount(8, $ids);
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
        $this->get(route('satellite.index'))->assertRedirect(route('login'));
        $farmer = User::factory()->create(['role' => 'farmer']);
        $this->actingAs($farmer)->get(route('satellite.index'))->assertOk();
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

        // 8-Item Corporate Website Restructuring Routes
        $this->get(route('services.agriculture.farmer'))->assertOk()->assertSee('YOUR COMPLETE', false);
        $this->get(route('services.agriculture.agripreneur'))->assertOk()->assertSee('For Agripreneurs', false);
        $this->get(route('services.agriculture.institutional-buyers'))->assertOk()->assertSee('Complete Procurement Control', false);
        $this->get(route('services.it-technology'))->assertOk()->assertSee('IT Consulting & Digital Transformation', false);
        $this->get(route('services.food-packaging'))->assertOk()->assertSee('Food Packaging & Disposable Solutions', false);
        $this->get(route('products.catalogue'))->assertOk()->assertSee('Commercial Products & Solutions', false);
        $this->get(route('products.it'))->assertOk()->assertSee('CCTV Surveillance Systems', false);
        $this->get(route('products.food-packaging'))->assertOk()->assertSee('Bagasse Products', false);
        $this->get(route('partner-network.index'))->assertOk()->assertSee('Partner & Commercial Network', false);
        $this->get(route('media.index'))->assertOk()->assertSee('News, Milestones & Media Releases', false);
        $this->get(route('careers.index'))->assertOk()->assertSee('Build Your Future', false);
        $this->get(route('contact.index'))->assertOk()->assertSee('Registered Office', false);
    }

    public function test_career_and_contact_enquiry_submissions_persist_to_database(): void
    {
        $careerResponse = $this->post(route('careers.enquiry'), [
            'name' => 'Suresh Patel',
            'email' => 'suresh.patel@example.com',
            'phone' => '+91 98765 43210',
            'vertical' => 'agriculture',
            'message' => 'Applying for Agronomist role.',
        ]);
        $careerResponse->assertRedirect(route('careers.index'));
        $careerResponse->assertSessionHas('success');
        $this->assertDatabaseHas('corporate_enquiries', [
            'type' => 'career',
            'email' => 'suresh.patel@example.com',
        ]);

        $contactResponse = $this->post(route('contact.send'), [
            'name' => 'Rajesh Sharma',
            'email' => 'rajesh@example.com',
            'subject' => 'Partnership Inquiry',
            'message' => 'Interested in procuring bulk commodities.',
        ]);
        $contactResponse->assertRedirect(route('contact.index'));
        $contactResponse->assertSessionHas('success');
        $this->assertDatabaseHas('corporate_enquiries', [
            'type' => 'contact',
            'email' => 'rajesh@example.com',
        ]);

        $businessResponse = $this->post(route('partner-network.register.submit'), [
            'organization_name' => 'Gujarat Agro Traders',
            'name' => 'Mahesh Patel',
            'email' => 'mahesh@gujaratagro.in',
            'phone' => '9876543210',
            'vertical' => 'logistics',
        ]);
        $businessResponse->assertRedirect(route('partner-network.register'));
        $businessResponse->assertSessionHas('success');
        $this->assertDatabaseHas('corporate_enquiries', [
            'type' => 'business_partnership',
            'organization_name' => 'Gujarat Agro Traders',
        ]);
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
        $response->assertSee('id="menu-btn-industry-service"', false);
        $response->assertSee('id="menu-btn-products"', false);
        $response->assertSee('id="menu-btn-partner-network"', false);

        // Direct links
        $response->assertSee('id="nav-link-home"', false);
        $response->assertSee('id="nav-link-about-us"', false);
        $response->assertSee('id="nav-link-media"', false);
        $response->assertSee('id="nav-link-career"', false);
        $response->assertSee('id="nav-link-contact-us"', false);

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

        // Industry Service mega menu panel exists
        $response->assertSee('id="mega-panel-industry-service"', false);

        // Contains all farmer services routes within Industry Service panel
        $response->assertSee(route('services.agriculture.farmer'), false);
        $response->assertSee(route('services.agriculture.agripreneur'), false);
        $response->assertSee(route('services.agriculture.institutional-buyers'), false);
        $response->assertSee(route('soil.index'), false);
        $response->assertSee(route('mandi.index'), false);
        $response->assertSee(route('services.it-technology'), false);
        $response->assertSee(route('services.food-packaging'), false);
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

        // 5. Verify the destination page resolves with OK status for authenticated farmer
        $farmer = User::factory()->create(['role' => 'farmer']);
        $satelliteResponse = $this->actingAs($farmer)->get(route('satellite.index'));
        $satelliteResponse->assertOk();
        $satelliteResponse->assertSee('Satellite Land Mapping');
        $satelliteResponse->assertSee('satellite-map');
        $satelliteResponse->assertSee('Download Satellite Mapping Report (PDF)');
        $satelliteResponse->assertSee('Request Satellite Land Mapping for New Parcel');
        $satelliteResponse->assertDontSee('Book Soil Test for this Parcel');
    }
}
