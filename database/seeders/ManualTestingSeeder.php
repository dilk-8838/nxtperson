<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Local data for hands-on testing: demo accounts, priced and stocked products, and a second administrator.
 * Prices are sample values, not supplier quotes.
 */
class ManualTestingSeeder extends Seeder
{
    private const PRICES = [864, 1750, 18.50, 1200, 266.50, 1350, 266.50, 340, 480, 220, 490, 350, 380, 210, 3600, 2850];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('ManualTestingSeeder runs only in a local or testing environment.');
        }

        $this->call(DatabaseSeeder::class);

        $org = SupplierOrganization::where('slug', 'agritech-inputs-gujarat')->firstOrFail();
        foreach (Product::orderBy('id')->take(count(self::PRICES))->get() as $index => $product) {
            $product->update([
                'supplier_organization_id' => $org->id,
                'unit_price' => self::PRICES[$index],
                'stock_quantity' => 100,
                'is_available' => true,
                'min_order_quantity' => str_contains($product->name, 'Urea') ? 5 : 1,
            ]);
        }

        // Notified bio-pesticides carry 5% while the crop-protection category defaults to 18%
        Product::where('name', 'like', 'NeemAzal%')->orWhere('name', 'like', 'Trichoderma%')
            ->update(['hsn_code' => '3808', 'gst_rate_bps' => 500]);

        $distributor = User::where('email', 'distributor.anand@demo.nxtperson.farm')->firstOrFail();
        SupplierMember::updateOrCreate(
            ['supplier_organization_id' => $org->id, 'user_id' => $distributor->id],
            ['role_in_org' => SupplierMember::ROLE_MANAGER, 'status' => SupplierMember::STATUS_ACTIVE, 'is_primary_contact' => false]
        );

        User::updateOrCreate(
            ['email' => 'admin2@demo.nxtperson.farm'],
            ['name' => 'Second Administrator', 'phone' => '9876543299', 'role' => 'admin', 'status' => 'active', 'district' => 'Ahmedabad', 'state' => 'Gujarat', 'pincode' => '380001', 'password' => Hash::make('demo1234')]
        );
    }
}
