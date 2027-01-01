<?php

namespace Database\Seeders;

use App\Models\BuyerMeeting;
use App\Models\LandParcel;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\SoilTestRequest;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Database\Seeder;

class PlatformUpgradeSeeder extends Seeder
{
    public function run(): void
    {
        $farmer = User::where('email', 'suresh.patel@demo.nxtperson.farm')->first()
            ?? User::where('role', 'farmer')->first();

        $buyer = User::where('email', 'buyer.adani@demo.nxtperson.farm')->first()
            ?? User::where('role', 'buyer')->first();

        $supplierOrg = SupplierOrganization::first();

        // 1. Seed Land Parcels for Satellite Mapping
        LandParcel::updateOrCreate(
            ['parcel_code' => 'GJ-RJK-0104'],
            [
                'farmer_id' => $farmer?->id,
                'farm_name' => 'Patel Agro Farms (Gondal Cluster) — Plot 1',
                'district' => 'Rajkot',
                'taluka' => 'Gondal',
                'village' => 'Gondal',
                'area_acres' => 4.20,
                'crop_name' => 'Bt-Cotton (Hybrid RCH-659)',
                'crop_stage' => 'Square & Boll Formation (Day 78)',
                'soil_type' => 'Medium Black Cotton Soil (Regur)',
                'irrigation_type' => 'Automated Micro-Drip with Fertigation',
                'center_latitude' => 21.9619000,
                'center_longitude' => 70.7923000,
                'boundary_geojson' => [
                    'type' => 'Polygon',
                    'coordinates' => [
                        [
                            [70.7905, 21.9605],
                            [70.7942, 21.9610],
                            [70.7938, 21.9635],
                            [70.7901, 21.9628],
                            [70.7905, 21.9605],
                        ],
                    ],
                ],
                'satellite_provider' => 'Sentinel-2 (Copernicus ESA)',
                'imagery_date' => '2026-11-01',
                'cloud_coverage_percentage' => 1.20,
                'ndvi_mean' => 0.682,
                'ndwi_mean' => 0.412,
                'health_status' => 'Optimal Vegetative Vigor',
            ]
        );

        LandParcel::updateOrCreate(
            ['parcel_code' => 'GJ-AND-0209'],
            [
                'farmer_id' => $farmer?->id,
                'farm_name' => 'Charotar Green Plantation — Plot 2',
                'district' => 'Anand',
                'taluka' => 'Borsad',
                'village' => 'Borsad',
                'area_acres' => 2.50,
                'crop_name' => 'Grand Naine Banana (G9)',
                'crop_stage' => 'Vegetative Shooting Stage (Month 6)',
                'soil_type' => 'Alluvial Sandy Loam (Goradu)',
                'irrigation_type' => 'Surface Basin & Sub-surface Drip',
                'center_latitude' => 22.4131000,
                'center_longitude' => 72.9015000,
                'boundary_geojson' => [
                    'type' => 'Polygon',
                    'coordinates' => [
                        [
                            [72.8995, 22.4118],
                            [72.9032, 22.4125],
                            [72.9028, 22.4145],
                            [72.8990, 22.4138],
                            [72.8995, 22.4118],
                        ],
                    ],
                ],
                'satellite_provider' => 'Sentinel-2 (Copernicus ESA)',
                'imagery_date' => '2026-10-28',
                'cloud_coverage_percentage' => 0.80,
                'ndvi_mean' => 0.745,
                'ndwi_mean' => 0.520,
                'health_status' => 'High Biomass Canopy',
            ]
        );

        LandParcel::updateOrCreate(
            ['parcel_code' => 'GJ-BNS-0315'],
            [
                'farmer_id' => $farmer?->id,
                'farm_name' => 'Banaskantha Tuber Estates — Plot 3',
                'district' => 'Banaskantha',
                'taluka' => 'Deesa',
                'village' => 'Deesa Rural',
                'area_acres' => 3.80,
                'crop_name' => 'Kufri Jyoti Potato',
                'crop_stage' => 'Tuber Initiation (Day 42)',
                'soil_type' => 'Light Sandy Loam (Well-drained)',
                'irrigation_type' => 'Center Pivot & Mini-Sprinklers',
                'center_latitude' => 24.2585000,
                'center_longitude' => 72.1764000,
                'boundary_geojson' => [
                    'type' => 'Polygon',
                    'coordinates' => [
                        [
                            [72.1742, 24.2568],
                            [72.1785, 24.2575],
                            [72.1778, 24.2602],
                            [72.1736, 24.2594],
                            [72.1742, 24.2568],
                        ],
                    ],
                ],
                'satellite_provider' => 'Sentinel-2 (Copernicus ESA)',
                'imagery_date' => '2026-11-02',
                'cloud_coverage_percentage' => 2.10,
                'ndvi_mean' => 0.590,
                'ndwi_mean' => 0.380,
                'health_status' => 'Moderate (Moisture Alert)',
            ]
        );

        // 2. Seed Soil Test Requests for Suresh Patel
        if ($farmer) {
            SoilTestRequest::updateOrCreate(
                ['request_number' => 'STR-2026-90412'],
                [
                    'farmer_id' => $farmer->id,
                    'farmer_name' => $farmer->name,
                    'phone' => $farmer->phone,
                    'email' => $farmer->email,
                    'farm_name' => 'Patel Agro Farms (Gondal Cluster) — Plot 1',
                    'district' => 'Rajkot',
                    'taluka' => 'Gondal',
                    'village' => 'Gondal',
                    'area_acres' => 4.20,
                    'current_crop' => 'Bt-Cotton',
                    'testing_package' => 'comprehensive_micronutrient',
                    'preferred_date' => now()->addDays(5)->toDateString(),
                    'notes' => 'Looking for complete micronutrient (Zinc, Boron, Iron) analysis prior to rabi top-dressing.',
                    'status' => SoilTestRequest::STATUS_SCHEDULED,
                    'scheduled_at' => now()->addDays(5)->setHour(10)->setMinute(0),
                    'admin_notes' => 'Assigned field agronomist Vijay Joshi for core sample collection with GPS logging.',
                ]
            );

            SoilTestRequest::updateOrCreate(
                ['request_number' => 'STR-2026-88104'],
                [
                    'farmer_id' => $farmer->id,
                    'farmer_name' => $farmer->name,
                    'phone' => $farmer->phone,
                    'email' => $farmer->email,
                    'farm_name' => 'Patel Agro Farms (North Parcel)',
                    'district' => 'Rajkot',
                    'taluka' => 'Gondal',
                    'village' => 'Gondal',
                    'area_acres' => 2.50,
                    'current_crop' => 'Groundnut (Kharif Harvested)',
                    'testing_package' => 'standard_npk',
                    'preferred_date' => now()->subDays(18)->toDateString(),
                    'notes' => 'Post-harvest NPK residual assessment for planning rabi wheat rotation.',
                    'status' => SoilTestRequest::STATUS_REPORT_AVAILABLE,
                    'scheduled_at' => now()->subDays(17)->setHour(11)->setMinute(30),
                    'sample_collected_at' => now()->subDays(15)->setHour(14)->setMinute(0),
                    'report_available_at' => now()->subDays(10)->setHour(16)->setMinute(0),
                    'admin_notes' => 'Laboratory analysis complete (Soil Health Card standards). Low Available Nitrogen; recommend 40kg urea/ha supplement.',
                ]
            );
        }

        // 3. Seed Buyer Meetings for Buyer Portal
        if ($buyer) {
            BuyerMeeting::updateOrCreate(
                ['meeting_number' => 'MTG-2026-001'],
                [
                    'buyer_id' => $buyer->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'supplier_name' => $supplierOrg?->legal_name ?? 'Saurashtra Agro Producers FPO',
                    'title' => 'Bulk Groundnut Grade-A Procurement Sourcing (Q4)',
                    'agenda' => 'Finalize 150MT certified groundnut pod contract, moisture limit verification, and APMC warehouse dispatch schedules.',
                    'scheduled_at' => now()->addDays(1)->setHour(11)->setMinute(0),
                    'duration_minutes' => 45,
                    'meeting_type' => 'virtual',
                    'meeting_link' => 'https://meet.nxtperson.farm/mtg-2026-001',
                    'location' => 'Online Video Conference',
                    'status' => BuyerMeeting::STATUS_SCHEDULED,
                    'notes' => 'Pre-audit quality inspection report shared in portal.',
                ]
            );

            BuyerMeeting::updateOrCreate(
                ['meeting_number' => 'MTG-2026-002'],
                [
                    'buyer_id' => $buyer->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'supplier_name' => 'Gujarat Apex Cotton Farmers Cooperative',
                    'title' => 'Bt-Cotton Fiber Length & Ginning QA Protocol Review',
                    'agenda' => 'Review AI visual grading batch metrics and calibrate laboratory staple length confirmation tests.',
                    'scheduled_at' => now()->addDays(3)->setHour(14)->setMinute(30),
                    'duration_minutes' => 30,
                    'meeting_type' => 'virtual',
                    'meeting_link' => 'https://meet.nxtperson.farm/mtg-2026-002',
                    'location' => 'Online Video Conference',
                    'status' => BuyerMeeting::STATUS_SCHEDULED,
                    'notes' => 'Technical agronomist and procurement lead attending.',
                ]
            );

            BuyerMeeting::updateOrCreate(
                ['meeting_number' => 'MTG-2026-003'],
                [
                    'buyer_id' => $buyer->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'supplier_name' => 'Banas Agri Logistics & Cold Storage Hub',
                    'title' => 'Deesa Potato Cold Storage & Reefer Logistics Logistics Sync',
                    'agenda' => 'Inspect palletized loading bays and reefer temperature telemetry feeds for inter-state transit.',
                    'scheduled_at' => now()->addDays(6)->setHour(10)->setMinute(0),
                    'duration_minutes' => 60,
                    'meeting_type' => 'in_person',
                    'location' => 'APMC Terminal Yard, Deesa, Gujarat',
                    'status' => BuyerMeeting::STATUS_SCHEDULED,
                    'notes' => 'Site visit with warehouse supervisor and cold-chain transporter.',
                ]
            );

            // 4. Seed Real Purchase Orders for Deliveries, Tracking & Financial Metrics
            PurchaseOrder::updateOrCreate(
                ['po_number' => 'PO-2026-GJ-1001'],
                [
                    'buyer_id' => $buyer->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'seller_user_id' => $farmer?->id,
                    'seller_type' => 'farmer',
                    'item_type' => 'produce',
                    'item_description' => 'Grade-A Groundnut (Samrat Pods, Pod Moisture 7.2%)',
                    'quantity' => 120.00,
                    'unit' => 'Quintal',
                    'unit_price' => 6500.00,
                    'subtotal' => 780000.00,
                    'additional_charges' => 12000.00,
                    'tax_amount' => 0.00,
                    'total_amount' => 792000.00,
                    'delivery_address' => 'Saurashtra Agro Logistics Hub, Terminal 3, Mundra Road, Rajkot, Gujarat',
                    'delivery_district' => 'Rajkot',
                    'status' => PurchaseOrder::STATUS_CONFIRMED,
                    'payment_status' => PurchaseOrder::PAYMENT_ESCROW_HELD,
                    'payment_terms' => 'Direct ESCROW upon verified weighing & optical QA report',
                    'estimated_delivery_date' => now()->addDays(3)->toDateString(),
                    'notes' => 'Transporter: Kutch-Saurashtra Agri Logistics (GJ-03-BX-4120) | Tracking: TRK-GJ-88210 | Pre-dispatch quality assessment confirmed Grade-A lot status.',
                    'created_at' => now()->subDays(2),
                ]
            );

            PurchaseOrder::updateOrCreate(
                ['po_number' => 'PO-2026-GJ-1002'],
                [
                    'buyer_id' => $buyer->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'seller_user_id' => $farmer?->id,
                    'seller_type' => 'fpo',
                    'item_type' => 'produce',
                    'item_description' => 'Certified Bt-Cotton (Hybrid RCH-659, Staple Length 29.5mm)',
                    'quantity' => 85.00,
                    'unit' => 'Quintal',
                    'unit_price' => 7200.00,
                    'subtotal' => 612000.00,
                    'additional_charges' => 8500.00,
                    'tax_amount' => 0.00,
                    'total_amount' => 620500.00,
                    'delivery_address' => 'Saurashtra Spinning Mills Yard, Sanand-Viramgam Highway, Ahmedabad, Gujarat',
                    'delivery_district' => 'Ahmedabad',
                    'status' => PurchaseOrder::STATUS_DISPATCHED,
                    'payment_status' => PurchaseOrder::PAYMENT_ESCROW_HELD,
                    'payment_terms' => 'ESCROW settlement within 24 hours of weighbridge receipt',
                    'estimated_delivery_date' => now()->addDay()->toDateString(),
                    'notes' => 'Transporter: Shreeji Reefer Express (GJ-01-CZ-9912) | Tracking: TRK-GJ-99415 | Dispatched from Gondal aggregation hub. Telemetry GPS active.',
                    'created_at' => now()->subDays(4),
                ]
            );

            PurchaseOrder::updateOrCreate(
                ['po_number' => 'PO-2026-GJ-1003'],
                [
                    'buyer_id' => $buyer->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'seller_user_id' => $farmer?->id,
                    'seller_type' => 'fpo',
                    'item_type' => 'produce',
                    'item_description' => 'Kufri Jyoti Processing Potato (Specific Gravity > 1.080)',
                    'quantity' => 200.00,
                    'unit' => 'Quintal',
                    'unit_price' => 2100.00,
                    'subtotal' => 420000.00,
                    'additional_charges' => 6000.00,
                    'tax_amount' => 0.00,
                    'total_amount' => 426000.00,
                    'delivery_address' => 'Central Food Processing Complex, Hazira, Surat, Gujarat',
                    'delivery_district' => 'Surat',
                    'status' => PurchaseOrder::STATUS_DELIVERED,
                    'payment_status' => PurchaseOrder::PAYMENT_PAID_OFFLINE,
                    'payment_terms' => 'Settled via APMC e-mandate upon batch quality certification',
                    'estimated_delivery_date' => now()->subDays(6)->toDateString(),
                    'actual_delivery_date' => now()->subDays(5)->toDateString(),
                    'notes' => 'Transporter: Banas Agri Haulage (GJ-08-TT-1188) | Tracking: TRK-GJ-70144 | Received in optimal condition. Quality rating 4.9/5 submitted.',
                    'created_at' => now()->subDays(12),
                ]
            );

            PurchaseOrder::updateOrCreate(
                ['po_number' => 'PO-2026-GJ-1004'],
                [
                    'buyer_id' => $buyer->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'seller_user_id' => $farmer?->id,
                    'seller_type' => 'farmer',
                    'item_type' => 'produce',
                    'item_description' => 'Grand Naine Banana (G9 Export Grade, 13kg Corrugated Boxes)',
                    'quantity' => 50.00,
                    'unit' => 'Quintal',
                    'unit_price' => 1800.00,
                    'subtotal' => 90000.00,
                    'additional_charges' => 2000.00,
                    'tax_amount' => 0.00,
                    'total_amount' => 92000.00,
                    'delivery_address' => 'Cold Chain Terminal 2, Makarpura GIDC, Vadodara, Gujarat',
                    'delivery_district' => 'Vadodara',
                    'status' => PurchaseOrder::STATUS_PROCESSING,
                    'payment_status' => PurchaseOrder::PAYMENT_PENDING,
                    'payment_terms' => 'Due upon pre-cooling certification',
                    'estimated_delivery_date' => now()->addDays(5)->toDateString(),
                    'notes' => 'Transporter: Charotar Farm Cargo (GJ-07-AA-4301) | Tracking: TRK-GJ-66120 | Currently in packhouse washing, sorting, and fungicide treatment.',
                    'created_at' => now()->subHours(18),
                ]
            );

            // 5. Seed RFQs and Quotations for Quotes Breakdown
            $rfq1 = Rfq::updateOrCreate(
                ['rfq_number' => 'RFQ-2026-001'],
                [
                    'buyer_id' => $buyer->id,
                    'title' => 'Rabi Season Certified Mustard & Castor Procurement',
                    'item_type' => 'produce',
                    'quantity' => 100.00,
                    'unit' => 'Quintal',
                    'target_price_per_unit' => 5200.00,
                    'delivery_district' => 'Ahmedabad',
                    'delivery_address' => 'Industrial Grain Silo Complex, Ahmedabad',
                    'target_delivery_date' => now()->addDays(20)->toDateString(),
                    'status' => Rfq::STATUS_QUOTATIONS_RECEIVED,
                    'closes_at' => now()->addDays(7),
                ]
            );

            Quotation::updateOrCreate(
                ['quotation_number' => 'QUO-2026-001'],
                [
                    'rfq_id' => $rfq1->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'seller_user_id' => $supplierOrg?->user_id ?? $farmer?->id,
                    'seller_type' => 'supplier_org',
                    'quoted_quantity' => 100.00,
                    'unit' => 'Quintal',
                    'unit_price' => 5400.00,
                    'total_amount' => 540000.00,
                    'status' => Quotation::STATUS_PENDING,
                    'estimated_delivery_date' => now()->addDays(18)->toDateString(),
                    'valid_until' => now()->addDays(10)->toDateString(),
                ]
            );

            Quotation::updateOrCreate(
                ['quotation_number' => 'QUO-2026-002'],
                [
                    'rfq_id' => $rfq1->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'seller_user_id' => $farmer?->id,
                    'seller_type' => 'fpo',
                    'quoted_quantity' => 100.00,
                    'unit' => 'Quintal',
                    'unit_price' => 5150.00,
                    'total_amount' => 515000.00,
                    'status' => Quotation::STATUS_ACCEPTED,
                    'estimated_delivery_date' => now()->addDays(15)->toDateString(),
                    'valid_until' => now()->addDays(8)->toDateString(),
                ]
            );

            $rfq2 = Rfq::updateOrCreate(
                ['rfq_number' => 'RFQ-2026-002'],
                [
                    'buyer_id' => $buyer->id,
                    'title' => 'Premium Desi Chana (Bengal Gram) Bulk Lots',
                    'item_type' => 'produce',
                    'quantity' => 150.00,
                    'unit' => 'Quintal',
                    'target_price_per_unit' => 5500.00,
                    'delivery_district' => 'Rajkot',
                    'delivery_address' => 'APMC Gondal Yard Godown 14',
                    'target_delivery_date' => now()->addDays(25)->toDateString(),
                    'status' => Rfq::STATUS_OPEN,
                    'closes_at' => now()->addDays(10),
                ]
            );

            Quotation::updateOrCreate(
                ['quotation_number' => 'QUO-2026-003'],
                [
                    'rfq_id' => $rfq2->id,
                    'supplier_organization_id' => $supplierOrg?->id,
                    'seller_user_id' => $farmer?->id,
                    'seller_type' => 'fpo',
                    'quoted_quantity' => 150.00,
                    'unit' => 'Quintal',
                    'unit_price' => 5500.00,
                    'total_amount' => 825000.00,
                    'status' => Quotation::STATUS_PENDING,
                    'estimated_delivery_date' => now()->addDays(22)->toDateString(),
                    'valid_until' => now()->addDays(12)->toDateString(),
                ]
            );
        }
    }
}
