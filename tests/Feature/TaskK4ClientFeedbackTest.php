<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskK4ClientFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_verticals_in_mandatory_global_order(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $content = $response->getContent();

        $itPos = strpos($content, 'id="hero-slide-technology"');
        $agriPos = strpos($content, 'id="hero-slide-agriculture"');
        $packPos = strpos($content, 'id="hero-slide-packaging"');
        $this->assertNotFalse($itPos);
        $this->assertNotFalse($agriPos);
        $this->assertNotFalse($packPos);
        $this->assertTrue($itPos < $agriPos && $agriPos < $packPos, 'Carousel slides must be ordered IT -> Agriculture -> Packaging');

        $sectionPos = strpos($content, 'id="industry-verticals"');
        $this->assertNotFalse($sectionPos);
        $vIt = strpos($content, 'IT &amp; Technology Service', $sectionPos);
        $vAgri = strpos($content, 'Agriculture &amp; Agritech', $sectionPos);
        $vPack = strpos($content, 'Packaging &amp; Paper Products', $sectionPos);
        $this->assertNotFalse($vIt);
        $this->assertNotFalse($vAgri);
        $this->assertNotFalse($vPack);
        $this->assertTrue($vIt < $vAgri && $vAgri < $vPack, 'Homepage vertical cards must be ordered IT -> Agriculture -> Packaging');
    }

    public function test_navigation_config_follows_mandatory_vertical_order(): void
    {
        $items = collect(config('navigation.items'))->keyBy('id');

        $serviceRoutes = collect($items['industry-service']['columns'])->pluck('route')->all();
        $this->assertSame(
            ['services.it-technology', 'services.agriculture', 'services.food-packaging'],
            $serviceRoutes
        );

        $productTitles = collect($items['products']['columns'])->pluck('default_title')->all();
        $this->assertSame(
            [
                'IT Products',
                'Agricultural Products & Master Directory',
                'Packaging & Paper Products',
            ],
            $productTitles
        );
    }

    public function test_footer_uses_clean_registered_office_heading_and_preserves_anand_address(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('Registered Office (Anand)');
        $response->assertSee('Registered Office:');
        $response->assertSee('Dist. Anand 388 220, Gujarat');
    }

    public function test_about_page_removes_old_phases_vision_numbers_and_fixes_team_profile(): void
    {
        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertDontSee('Phase I · 2026');
        $response->assertDontSee('Phase II · Integration');
        $response->assertDontSee('Phase III · Mandate');
        $response->assertDontSee('Dilsukh Labana');
        $response->assertDontSee('LinkedIn profile pending confirmation');

        $response->assertSee('Built for Practical Change, Rooted in Purpose');
        $response->assertSee('Our Vision');
        $response->assertSee('Our Mission');
        $response->assertSee('Our Commitment');
        $response->assertSee('Dilkhush Labana');
        $response->assertSee('Core Team');

        $content = $response->getContent();
        $verticalsPos = strpos($content, 'id="verticals"');
        $this->assertNotFalse($verticalsPos);
        $vIt = strpos($content, 'Vertical 01 · Technology', $verticalsPos);
        $vAgri = strpos($content, 'Vertical 02 · Agritech', $verticalsPos);
        $vPack = strpos($content, 'Vertical 03 · Packaging', $verticalsPos);
        $this->assertNotFalse($vIt);
        $this->assertNotFalse($vAgri);
        $this->assertNotFalse($vPack);
        $this->assertTrue($vIt < $vAgri && $vAgri < $vPack);

        $itPanel = strpos($content, 'id="about-problem-tabs-panel-it"');
        $agriPanel = strpos($content, 'id="about-problem-tabs-panel-agriculture"');
        $packPanel = strpos($content, 'id="about-problem-tabs-panel-packaging"');
        $this->assertNotFalse($itPanel);
        $this->assertNotFalse($agriPanel);
        $this->assertNotFalse($packPanel);
        $this->assertTrue($itPanel < $agriPanel && $agriPanel < $packPanel);
    }

    public function test_it_services_page_displays_target_sectors_and_vertical_01(): void
    {
        $response = $this->get(route('services.it-technology'));

        $response->assertOk();
        $response->assertDontSee('Where Our Technology Fits');
        $response->assertSee('Vertical 01 — IT &amp; Technology Service', false);
        $response->assertSee('Target Sectors');
        $response->assertSee('Education');
        $response->assertSee('Healthcare');
        $response->assertSee('Warehousing &amp; Logistics', false);
        $response->assertSee('Energy');
    }

    public function test_agriculture_page_replaces_repetitive_pillar_numbering(): void
    {
        $response = $this->get(route('services.agriculture'));

        $response->assertOk();
        $response->assertDontSee('Our Four Solution Pillars');
        $response->assertDontSee('>Pillar 1<', false);
        $response->assertDontSee('>Pillar 2<', false);
        $response->assertDontSee('>Pillar 3<', false);
        $response->assertDontSee('>Pillar 4<', false);
        $response->assertSee('Quality Assurance &amp; Farm-Gate Grading', false);
        $response->assertSee('Precision Agriculture &amp; Smart Irrigation', false);
        $response->assertSee('Crop Advisory &amp; Digital Farmer Support', false);
        $response->assertSee('Integrated Agricultural Marketplace');
    }

    public function test_products_catalogue_and_media_follow_mandatory_vertical_order(): void
    {
        $catalogueResponse = $this->get(route('products.catalogue'));
        $catalogueResponse->assertOk();
        $catContent = $catalogueResponse->getContent();
        $cIt = strpos($catContent, 'IT &amp; Technology Service');
        $cAgri = strpos($catContent, 'Agriculture &amp; Agritech');
        $cPack = strpos($catContent, 'Packaging &amp; Paper Products');
        $this->assertNotFalse($cIt);
        $this->assertNotFalse($cAgri);
        $this->assertNotFalse($cPack);
        $this->assertTrue($cIt < $cAgri && $cAgri < $cPack);

        $mediaResponse = $this->get(route('media.index'));
        $mediaResponse->assertOk();
        $mediaContent = $mediaResponse->getContent();
        $mIt = strpos($mediaContent, 'IT &amp; Technology Service');
        $mAgri = strpos($mediaContent, 'Agriculture &amp; Agritech');
        $mPack = strpos($mediaContent, 'Packaging &amp; Paper Products');
        $this->assertNotFalse($mIt);
        $this->assertNotFalse($mAgri);
        $this->assertNotFalse($mPack);
        $this->assertTrue($mIt < $mAgri && $mAgri < $mPack);
    }

    public function test_distributor_directory_hides_internal_sync_status_and_farmer_shop_links_to_locator(): void
    {
        $dirResponse = $this->get(route('distributors.index'));
        $dirResponse->assertOk();
        $dirResponse->assertDontSee('Google Places Sync: Disabled');
        $dirResponse->assertSee('Find Distributors &amp; Local Agro Stores', false);
        $dirResponse->assertSee('No matching distributors found');

        $farmer = User::factory()->create(['role' => 'farmer']);
        $shopResponse = $this->actingAs($farmer)->get(route('farmer.shop'));
        $shopResponse->assertOk();
        $shopResponse->assertSee(route('distributors.index'), false);
        $shopResponse->assertSee('Find Local Agro Stores');
        $shopResponse->assertDontSee('Verified Regional Input Dealers');
    }

    public function test_distributor_lookup_api_respects_contact_public_and_nxtperson_verification(): void
    {
        $dist = Distributor::create([
            'name' => 'Private Contact Dealer',
            'business_name' => 'Test Agro Store',
            'license_number' => 'LIC-TEST-001',
            'district' => 'Anand',
            'taluka' => 'Umreth',
            'address' => 'Main Road',
            'pincode' => '388220',
            'phone' => '9999999999',
            'whatsapp' => '9999999999',
            'is_active' => true,
            'is_verified' => true,
            'source_type' => 'public_listing',
            'verification_status' => 'unverified',
            'contact_public' => false,
        ]);

        $response = $this->getJson(route('api.distributors.lookup', ['pincode' => '388220']));
        $response->assertOk();
        $item = collect($response->json('data'))->firstWhere('id', $dist->id);
        $this->assertNotNull($item);
        $this->assertNull($item['phone']);
        $this->assertNull($item['whatsapp']);
        $this->assertFalse($item['is_nxtperson_verified']);
    }
}
