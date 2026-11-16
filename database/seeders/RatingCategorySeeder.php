<?php

namespace Database\Seeders;

use App\Models\RatingCategory;
use Illuminate\Database\Seeder;

class RatingCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // A. Farmers (rated by buyers)
            [
                'entity_type' => 'farmer',
                'slug' => 'produce_quality',
                'name' => 'Produce Quality',
                'description' => 'Crop health, maturity, and intrinsic freshness standards.',
            ],
            [
                'entity_type' => 'farmer',
                'slug' => 'quantity_accuracy',
                'name' => 'Quantity Accuracy',
                'description' => 'Match between declared farm weight and verified weighbridge quantity.',
            ],
            [
                'entity_type' => 'farmer',
                'slug' => 'packaging',
                'name' => 'Packaging & Crating',
                'description' => 'Quality of gunny bags, crates, or packaging protecting produce.',
            ],
            [
                'entity_type' => 'farmer',
                'slug' => 'timeliness',
                'name' => 'Timeliness of Delivery',
                'description' => 'Punctuality of harvest readiness and dispatch commitments.',
            ],
            [
                'entity_type' => 'farmer',
                'slug' => 'communication',
                'name' => 'Communication',
                'description' => 'Responsiveness and professional conduct during negotiations.',
            ],
            [
                'entity_type' => 'farmer',
                'slug' => 'description_accuracy',
                'name' => 'Accuracy of Listing Description',
                'description' => 'Truthfulness of advertised specifications, variety, and photos.',
            ],

            // B. Buyers (rated by farmers / sellers)
            [
                'entity_type' => 'buyer',
                'slug' => 'payment_reliability',
                'name' => 'Payment Reliability',
                'description' => 'Promptness in settling escrow or direct Mandi payment terms.',
            ],
            [
                'entity_type' => 'buyer',
                'slug' => 'pickup_timeliness',
                'name' => 'Pickup Timeliness',
                'description' => 'Adherence to designated truck arrival and pickup schedules.',
            ],
            [
                'entity_type' => 'buyer',
                'slug' => 'communication',
                'name' => 'Communication',
                'description' => 'Professionalism and clarity during trade discussions.',
            ],
            [
                'entity_type' => 'buyer',
                'slug' => 'professional_conduct',
                'name' => 'Professional Conduct',
                'description' => 'Respectful dealings and ethical business behavior.',
            ],
            [
                'entity_type' => 'buyer',
                'slug' => 'adherence_to_terms',
                'name' => 'Adherence to Agreed Terms',
                'description' => 'Honoring agreed rate per kg, volume thresholds, and timelines.',
            ],

            // C. Produce Lots (rated per specific harvested lot)
            [
                'entity_type' => 'produce_lot',
                'slug' => 'freshness',
                'name' => 'Freshness',
                'description' => 'Post-harvest freshness and absence of wilting or aging.',
            ],
            [
                'entity_type' => 'produce_lot',
                'slug' => 'appearance',
                'name' => 'Visual Appearance',
                'description' => 'Uniformity in color, sheen, size, and shape.',
            ],
            [
                'entity_type' => 'produce_lot',
                'slug' => 'actual_quality',
                'name' => 'Actual Quality',
                'description' => 'Overall taste, firmness, and absence of rot or disease.',
            ],
            [
                'entity_type' => 'produce_lot',
                'slug' => 'condition_upon_receipt',
                'name' => 'Condition Upon Receipt',
                'description' => 'Transit resilience and physical state upon unloading.',
            ],
            [
                'entity_type' => 'produce_lot',
                'slug' => 'grade_consistency',
                'name' => 'Consistency with Advertised Grade',
                'description' => 'Conformity with AI grade (Good/Fair) and defect margins.',
            ],
            [
                'entity_type' => 'produce_lot',
                'slug' => 'quantity_accuracy',
                'name' => 'Accuracy of Quantity',
                'description' => 'Net weight concordance upon receipt and tare deduction.',
            ],

            // D. Suppliers (rated by buyers / farmers)
            [
                'entity_type' => 'supplier',
                'slug' => 'product_authenticity',
                'name' => 'Product Authenticity',
                'description' => 'Genuine manufacturer brands with valid batch numbers and bar codes.',
            ],
            [
                'entity_type' => 'supplier',
                'slug' => 'product_quality',
                'name' => 'Product Quality',
                'description' => 'Formulation efficacy, proper shelf-life, and sealed packaging.',
            ],
            [
                'entity_type' => 'supplier',
                'slug' => 'delivery_reliability',
                'name' => 'Delivery Reliability',
                'description' => 'On-time delivery and safe transport of agricultural inputs.',
            ],
            [
                'entity_type' => 'supplier',
                'slug' => 'customer_support',
                'name' => 'Customer Support',
                'description' => 'Technical guidance and after-sales support.',
            ],
            [
                'entity_type' => 'supplier',
                'slug' => 'pricing_transparency',
                'name' => 'Pricing Transparency',
                'description' => 'Clear billing without hidden charges or unauthorized markups.',
            ],
            [
                'entity_type' => 'supplier',
                'slug' => 'order_fulfilment',
                'name' => 'Order Fulfilment',
                'description' => 'Complete delivery of ordered items without missing stock.',
            ],

            // E. Supplier Products (rated independently per catalogue item)
            [
                'entity_type' => 'product',
                'slug' => 'product_quality',
                'name' => 'Product Quality',
                'description' => 'Chemical or mechanical manufacturing standards and shelf-life.',
            ],
            [
                'entity_type' => 'product',
                'slug' => 'performance',
                'name' => 'Field Performance & Results',
                'description' => 'Effectiveness in improving crop yield, pest control, or soil health.',
            ],
            [
                'entity_type' => 'product',
                'slug' => 'packaging',
                'name' => 'Packaging Quality',
                'description' => 'Moisture-proof, tamper-evident, and durable container.',
            ],
            [
                'entity_type' => 'product',
                'slug' => 'description_accuracy',
                'name' => 'Accuracy of Description',
                'description' => 'Truthfulness of advertised active ingredients and specifications.',
            ],
            [
                'entity_type' => 'product',
                'slug' => 'value_for_money',
                'name' => 'Value for Money',
                'description' => 'Cost-effectiveness relative to field outcome.',
            ],
        ];

        foreach ($categories as $cat) {
            RatingCategory::updateOrCreate(
                ['entity_type' => $cat['entity_type'], 'slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
