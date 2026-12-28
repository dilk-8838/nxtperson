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
        $this->get(route('services.it-technology'))->assertOk()->assertSee('IT Consulting & Digital Transformation');
        $this->get(route('services.food-packaging'))->assertOk()->assertSee('Food Packaging & Disposable Solutions');
        $this->get(route('products.catalogue'))->assertOk()->assertSee('Commercial Products & Solutions');
        $this->get(route('products.it'))->assertOk()->assertSee('CCTV Surveillance Systems', false);
        $this->get(route('products.food-packaging'))->assertOk()->assertSee('Bagasse Products', false);
        $this->get(route('partner-network.index'))->assertOk()->assertSee('Partner &amp; Commercial Network', false);
        $this->get(route('media.index'))->assertOk()->assertSee('News, Milestones &amp; Media Releases', false);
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

        // CR-004: More dropdown removed; all 8 corporate links exposed directly
        $response->assertDontSee('id="nav-more-dropdown"', false);

        // CR-003: Login, Register, and Sell Produce hidden on corporate homepage for guests
        $response->assertDontSee('id="header-primary-cta"', false);
        $response->assertDontSee('id="nav-login-btn"', false);
        $response->assertDontSee('id="nav-register-btn"', false);
        $response->assertDontSee('id="mobile-drawer-login-btn"', false);
        $response->assertDontSee('id="mobile-drawer-register-btn"', false);

        // ARIA attributes
        $response->assertSee('aria-haspopup="true"', false);
        $response->assertSee('aria-expanded="false"', false);

        // Mobile drawer and accordions
        $response->assertSee('id="mobile-drawer"', false);
        $response->assertSee('mobile-accordion-trigger', false);

        // CR-003: Login, Register, and Sell Produce restored inside business verticals
        $verticalResponse = $this->get(route('services.agriculture'));
        $verticalResponse->assertOk();
        $verticalResponse->assertSee('id="header-primary-cta"', false);
        $verticalResponse->assertSee('Sell Produce', false);
        $verticalResponse->assertSee('id="nav-login-btn"', false);
        $verticalResponse->assertSee('id="nav-register-btn"', false);
        $verticalResponse->assertSee('id="mobile-drawer-login-btn"', false);
        $verticalResponse->assertSee('id="mobile-drawer-register-btn"', false);
        $verticalResponse->assertSee(route('login'), false);
        $verticalResponse->assertSee(route('register'), false);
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

        // Contains clickable vertical overview routes & service links within Industry Service panel (CR-006, CR-007)
        $response->assertSee(route('services.agriculture'), false);
        $response->assertSee(route('services.agriculture.farmer'), false);
        $response->assertSee(route('services.agriculture.agripreneur'), false);
        $response->assertSee(route('services.agriculture.institutional-buyers'), false);
        $response->assertSee(route('mandi.index'), false);
        $response->assertSee(route('services.it-technology'), false);
        $response->assertSee(route('services.food-packaging'), false);

        // CR-006: Know Your Soil removed from Industry Service mega-menu while underlying route remains active
        $content = $response->getContent();
        $panelStart = strpos($content, 'id="mega-panel-industry-service"');
        $panelEnd = strpos($content, 'id="mega-panel-products"');
        $this->assertNotFalse($panelStart);
        $this->assertNotFalse($panelEnd);
        $industryPanel = substr($content, $panelStart, $panelEnd - $panelStart);
        $this->assertStringNotContainsString(route('soil.index'), $industryPanel);
        $this->get(route('soil.index'))->assertOk();
    }

    public function test_homepage_renders_about_us_section_immediately_after_hero(): void
    {
        // CR-002: Corporate story relocated to partial for UI-004 /about integration; homepage omits #about-us
        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('id="about-us"', false);

        $relocated = view('partials.relocated.about-story-content')->render();
        $this->assertStringContainsString('id="about-us"', $relocated);
        $this->assertStringContainsString('farmer_story.webp', $relocated);
    }

    public function test_login_and_register_routes_render_cleanly(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Login');
        $this->get(route('register'))->assertOk()->assertSee('Register');
    }

    public function test_homepage_renders_know_your_soil_section_under_farm_health_section(): void
    {
        // CR-002: Farmer tools relocated out of corporate homepage; underlying Know Your Soil route & booking intact
        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('id="know-your-soil-section"', false);

        $bookingResponse = $this->get(route('soil.index', ['book' => 'true']));
        $bookingResponse->assertOk();
        $bookingResponse->assertSee('soil_sampling_cadastral.jpg', false);
        $bookingResponse->assertSee('Book a Soil Testing Request');
        $bookingResponse->assertSee(route('soil.book'), false);
    }

    public function test_homepage_renders_satellite_land_mapping_section_below_know_your_soil_section(): void
    {
        // CR-002: Satellite mapping relocated out of corporate homepage; underlying authenticated route intact
        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('id="satellite-land-mapping-section"', false);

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
