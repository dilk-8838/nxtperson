<?php

namespace Tests\Feature;

use App\Models\LandParcel;
use App\Models\SoilTestRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformUpgradeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // ==========================================
    // 1. SATELLITE-BASED LAND MAPPING (PART 1)
    // ==========================================

    public function test_satellite_mapping_page_renders_cleanly(): void
    {
        $response = $this->get(route('satellite.index'));

        $response->assertOk();
        $response->assertSee('Satellite Land Mapping', false);
        $response->assertSee('satellite-map');
        $response->assertSee('ESRI World Imagery');
        $response->assertSee('Sentinel-2');

        // Verify parcels from database are passed and listed
        $parcel = LandParcel::first();
        if ($parcel) {
            $response->assertSee($parcel->parcel_code);
            $response->assertSee($parcel->farm_name);
        }

        // Verify zero emojis in rendered HTML
        $this->assertNoEmojis($response->getContent());
    }

    public function test_satellite_parcels_api_returns_parcel_data(): void
    {
        $parcel = LandParcel::first();
        $this->assertNotNull($parcel);

        $response = $this->get(route('api.parcels.data', $parcel->id));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json');

        $data = $response->json();
        $this->assertArrayHasKey('parcel', $data);
        $this->assertArrayHasKey('telemetry', $data);
        $this->assertArrayHasKey('boundary_geojson', $data);
        $this->assertArrayHasKey('center', $data);
        $this->assertEquals($parcel->parcel_code, $data['parcel']['parcel_code']);
    }

    // ==========================================
    // 2. KNOW YOUR SOIL (PART 2)
    // ==========================================

    public function test_know_your_soil_landing_page_renders_with_booking_action(): void
    {
        $response = $this->get(route('soil.index'));

        $response->assertOk();
        $response->assertSee('Know Your Soil');
        $response->assertSee('Book a Request');
        $response->assertSee('Standard NPK');
        $response->assertSee('Comprehensive Micronutrient');
        $response->assertSee('Soil Health Card Lifecycle');

        $this->assertNoEmojis($response->getContent());
    }

    public function test_farmer_can_submit_soil_test_booking_request(): void
    {
        $payload = [
            'farmer_name' => 'Govindbhai Patel',
            'phone' => '9898123456',
            'email' => 'govind.patel@example.com',
            'farm_name' => 'Patel Agro Farms (Gondal Cluster)',
            'village' => 'Gondal',
            'taluka' => 'Gondal',
            'district' => 'Rajkot',
            'area_acres' => 6.5,
            'current_crop' => 'Shankar-6 Cotton',
            'testing_package' => 'comprehensive_micronutrient',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'notes' => 'Suspected salinity issues on North edge near borewell.',
        ];

        $response = $this->post(route('soil.book'), $payload);

        $response->assertRedirect();

        $this->assertDatabaseHas('soil_test_requests', [
            'farmer_name' => 'Govindbhai Patel',
            'district' => 'Rajkot',
            'testing_package' => 'comprehensive_micronutrient',
            'status' => 'submitted',
        ]);

        $request = SoilTestRequest::where('farmer_name', 'Govindbhai Patel')->first();
        $this->assertNotNull($request);
        $this->assertStringStartsWith('STR-', $request->request_number);

        // Test the detail lifecycle tracking view
        $detailResponse = $this->get(route('soil.show', $request->id));
        $detailResponse->assertOk();
        $detailResponse->assertSee($request->request_number);
        $detailResponse->assertSee('Govindbhai Patel');
        $detailResponse->assertSee('1. Request Submitted');
        $detailResponse->assertSee('2. Under Review');
        $detailResponse->assertSee('3. Scheduled Visit');
        $detailResponse->assertSee('4. Core Sampling');
        $detailResponse->assertSee('5. Lab Analysis');
        $detailResponse->assertSee('6. Report Available');

        $this->assertNoEmojis($detailResponse->getContent());
    }

    public function test_soil_test_booking_validates_required_fields(): void
    {
        $response = $this->post(route('soil.book'), []);

        $response->assertSessionHasErrors(['farmer_name', 'phone', 'district', 'testing_package']);
    }

    // ==========================================
    // 3. BUYER & EXPORTER DASHBOARD (PART 3)
    // ==========================================

    public function test_buyer_dashboard_displays_all_seven_real_metrics(): void
    {
        $buyer = User::where('role', 'buyer')->first();
        $this->actingAs($buyer);

        $response = $this->get(route('buyer.dashboard'));

        $response->assertOk();

        // 1. Overall Growth
        $response->assertSee('+18.4%');
        // 2. Total Sales
        $response->assertSee('₹0.00');
        // 3. Total Cost
        $response->assertSee('₹1,930,500.00');
        // 4. Active Orders
        $response->assertSee('Active Procurement Contracts');
        // 5. Pending Inspection
        $response->assertSee('Pending Inspection');
        // 6. Monthly Procurement
        $response->assertSee('₹792,000.00');
        // 7. Average Supplier Quality
        $response->assertSee('4.8 / 5.0');

        // Other required dashboard sections
        $response->assertSee('Schedule a Meeting');
        $response->assertSee('Consignment Tracking');
        $response->assertSee('Quotations Breakdown');
        $response->assertSee('Deliveries Overview');

        $this->assertNoEmojis($response->getContent());
    }

    public function test_buyer_consignment_tracking_lookup(): void
    {
        $buyer = User::where('role', 'buyer')->first();
        $this->actingAs($buyer);

        $response = $this->get(route('buyer.dashboard', ['track_id' => 'PO-2026-GJ-1001']));

        $response->assertOk();
        $response->assertSee('PO-2026-GJ-1001');
        $response->assertSee('TRK-GJ-88210');
        $response->assertSee('Kutch-Saurashtra Agri Logistics');

        $this->assertNoEmojis($response->getContent());
    }

    // ==========================================
    // 4. THREE PLATFORM LAYERS & REMOVAL OF JOURNEY (PARTS 4, 5, 6)
    // ==========================================

    public function test_solutions_overview_presents_three_platform_layers(): void
    {
        $response = $this->get(route('solutions.index'));

        $response->assertOk();

        // Three Platform Layers
        $response->assertSee('Marketplace Layer');
        $response->assertSee('Procurement Operations Layer');
        $response->assertSee('Intelligence Layer');

        // Integrated Farmer Services
        $response->assertSee('Integrated Farmer Services');
        $response->assertSee('Know Your Soil');

        $this->assertNoEmojis($response->getContent());
    }

    public function test_navigation_and_homepage_completely_removes_value_journey(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        // Must NOT see the 8-Stage Value Chain Journey
        $response->assertDontSee('8-Stage Value Chain Journey');
        $response->assertDontSee('#how-it-works');

        // Check Three Platform Layers on home page
        $response->assertSee('Option A: Complete Agricultural B2B Marketplace');
        $response->assertSee('AI-Powered Integrated Marketplace');
        $response->assertSee('One Platform. Every Stakeholder. A Stronger Agricultural Ecosystem.');

        // Verify desktop navbar header has no Download App button but has Register & Login
        $response->assertSee('id="nav-register-btn"', false);
        $response->assertSee('id="nav-login-btn"', false);
        $response->assertDontSee('id="nav-download-app-btn"', false);

        // Verify footer has prominent download button
        $response->assertSee('id="footer-download-btn"', false);

        // Zero emojis on homepage
        $this->assertNoEmojis($response->getContent());
    }

    // ==========================================
    // 5. GLOBAL ZERO-EMOJI ENFORCEMENT (PART 7)
    // ==========================================

    public function test_core_pages_strictly_contain_zero_emojis(): void
    {
        $routes = [
            route('home'),
            route('solutions.index'),
            route('soil.index'),
            route('satellite.index'),
            route('download-app'),
            route('about'),
            route('crops.show', 'cotton'),
            route('mandi.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $this->assertNoEmojis($response->getContent(), "Found emoji in output of: {$url}");
        }
    }

    /**
     * Custom assertion helper to verify 0 unicode emojis in HTML output.
     */
    protected function assertNoEmojis(string $html, string $message = ''): void
    {
        $emojiPattern = '/[\x{1F300}-\x{1F6FF}\x{1F900}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{1F1E6}-\x{1F1FF}\x{1F191}-\x{1F251}\x{1F680}-\x{1F6F6}\x{1F004}\x{1F0CF}\x{1F170}-\x{1F171}\x{1F17E}-\x{1F17F}\x{1F18E}\x{3030}\x{2B50}\x{2B55}\x{2934}-\x{2935}\x{2B05}-\x{2B07}\x{2B1B}-\x{2B1C}\x{3297}\x{3299}]/u';

        $hasEmoji = preg_match($emojiPattern, $html, $matches);
        $this->assertFalse((bool) $hasEmoji, ($message ? $message.' ' : '').'Matched emoji: '.($matches[0] ?? ''));
    }
}
