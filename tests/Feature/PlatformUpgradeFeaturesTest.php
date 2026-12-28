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
        $parcel = LandParcel::first();
        $farmer = $parcel?->farmer ?? User::factory()->create(['role' => 'farmer']);
        $response = $this->actingAs($farmer)->get(route('satellite.index'));

        $response->assertOk();
        $response->assertSee('Satellite Land Mapping', false);
        $response->assertSee('satellite-map');
        $response->assertSee('ESRI World Imagery');
        $response->assertSee('Sentinel-2');

        // Verify parcels from database are passed and listed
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

        $farmer = $parcel->farmer ?? User::factory()->create(['role' => 'farmer']);
        $response = $this->actingAs($farmer)->get(route('api.parcels.data', $parcel->id));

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

        // Test the detail lifecycle tracking view via the returned signed tracking URL
        $signedUrl = $response->headers->get('Location');
        $this->assertNotNull($signedUrl);
        $this->assertStringContainsString('signature=', $signedUrl);
        $detailResponse = $this->get($signedUrl);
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

        $expectedMonthly = \App\Models\PurchaseOrder::where('buyer_id', $buyer->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_amount');

        // Real DB-backed financial & operational metrics (NOT CA APPROVED notice preserved)
        $response->assertSee('Total Committed Cost');
        $response->assertSee('₹1,930,500.00');
        $response->assertSee('Monthly Procurement');
        $response->assertSee('₹'.number_format((float) $expectedMonthly, 2));
        $response->assertSee('Active Purchase Orders');
        $response->assertSee('Pending Inspection');
        $response->assertSee('NOT CA APPROVED');

        // Honest unavailable-data states replace fabricated +18.4% growth, hardcoded 0.00 sales & 4.8 rating fallback
        $response->assertDontSee('+18.4%');
        $response->assertSee('Insufficient prior data');
        $response->assertSee('Unavailable (buyer ledger not modeled)');
        $response->assertDontSee('4.8 / 5.0');
        $response->assertSee('No ratings yet');

        // Restored functional sections
        $response->assertSee('Schedule a Meeting');
        $response->assertSee('Consignment Tracking');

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

        // Must NOT see the 8-Stage Value Chain Journey or removed Option A/D comparison (CR-001)
        $response->assertDontSee('8-Stage Value Chain Journey');
        $response->assertDontSee('#how-it-works');
        $response->assertDontSee('Option A: Complete Agricultural B2B Marketplace');
        $response->assertDontSee('AI-Powered Integrated Marketplace');
        $response->assertDontSee('More Value. A Smarter Future.');

        // Check retained corporate homepage sections (CR-002)
        $response->assertSee('Three Distinct Industry Solutions.');
        $response->assertSee('IT &amp; Technology Service', false);
        $response->assertSee('Agriculture &amp; Agritech', false);
        $response->assertSee('Packaging &amp; Paper Products', false);
        $response->assertSee('Projects in 5 Industries');
        $response->assertSee('Partner Ecosystem:');
        $response->assertSee('Better Market Access');

        // CR-003: Verify desktop navbar hides Register, Login, and Download App on corporate homepage
        $response->assertDontSee('id="nav-register-btn"', false);
        $response->assertDontSee('id="nav-login-btn"', false);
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

        $farmer = User::factory()->create(['role' => 'farmer']);
        foreach ($routes as $url) {
            $response = $this->actingAs($farmer)->get($url);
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
