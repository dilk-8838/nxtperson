<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\CommercialPayment;
use App\Models\FarmerProfile;
use App\Models\FpoFarmerMembership;
use App\Models\FpoGateEntry;
use App\Models\FpoGateExit;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\Manufacturer;
use App\Models\MembershipOffboardingAuditLog;
use App\Models\ProduceLot;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\SoilTestRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Services\Dashboard\BuyerMetricsProvider;
use App\Services\OrganizationMembershipService;
use App\Support\SqliteSerializedWrite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Rem002BAuthorizationAndProductionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_aud005_fpo_gate_entry_rejects_mixed_farmer_lots_when_header_farmer_omitted(): void
    {
        $fpoAdmin = User::factory()->create(['role' => 'fpo']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'Rajkot FPO',
            'slug' => 'rajkot-fpo-'.Str::random(5),
            'organization_type' => 'FPC',
            'registration_number' => 'FPO-REG-001',
            'registered_address' => 'Rajkot APMC Yard',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => $fpoAdmin->email,
            'contact_phone' => '9800001241',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'is_active' => true,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoAdmin->id,
            'role_in_fpo' => 'admin',
            'status' => FpoMember::STATUS_ACTIVE,
        ]);

        $farmerA = User::factory()->create(['role' => 'farmer']);
        $farmerB = User::factory()->create(['role' => 'farmer']);

        FpoFarmerMembership::create([
            'fpo_organization_id' => $fpoOrg->id,
            'farmer_user_id' => $farmerA->id,
            'member_code' => 'FM-A-001',
            'status' => 'active',
            'joined_at' => now()->toDateString(),
        ]);
        FpoFarmerMembership::create([
            'fpo_organization_id' => $fpoOrg->id,
            'farmer_user_id' => $farmerB->id,
            'member_code' => 'FM-B-001',
            'status' => 'active',
            'joined_at' => now()->toDateString(),
        ]);

        $lotA = ProduceLot::create([
            'lot_number' => 'LOT-A-'.Str::random(5),
            'farmer_id' => $farmerA->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => 'approved',
        ]);
        $lotB = ProduceLot::create([
            'lot_number' => 'LOT-B-'.Str::random(5),
            'farmer_id' => $farmerB->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => 'approved',
        ]);

        $response = $this->actingAs($fpoAdmin)->post(route('fpo.gate-entries.store'), [
            'fpo_organization_id' => $fpoOrg->id,
            'gate_point' => 'Main Gate',
            'entry_type' => FpoGateEntry::ENTRY_TYPE_VEHICLE,
            'vehicle_number' => 'GJ-03-AB-1234',
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => 'Test Farmer',
            'crop_name' => 'Cotton',
            'declared_quantity' => 200,
            'declared_unit' => 'kg',
            'items' => [
                [
                    'produce_lot_id' => $lotA->id,
                    'crop_name' => 'Cotton',
                    'declared_quantity' => 100,
                    'declared_unit' => 'kg',
                ],
                [
                    'produce_lot_id' => $lotB->id,
                    'crop_name' => 'Cotton',
                    'declared_quantity' => 100,
                    'declared_unit' => 'kg',
                ],
            ],
        ]);

        $response->assertSessionHasErrors('items.1.produce_lot_id');
    }

    public function test_aud038_fpo_workflow_state_machine_blocks_invalid_transitions_and_reapprovals(): void
    {
        $fpoAdmin = User::factory()->create(['role' => 'fpo']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'Gondal FPO',
            'slug' => 'gondal-fpo-'.Str::random(5),
            'organization_type' => 'FPC',
            'registration_number' => 'FPO-REG-002',
            'registered_address' => 'Gondal APMC Yard',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => $fpoAdmin->email,
            'contact_phone' => '9800001242',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'is_active' => true,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoAdmin->id,
            'role_in_fpo' => 'admin',
            'status' => FpoMember::STATUS_ACTIVE,
        ]);

        $registeredEntry = FpoGateEntry::create([
            'entry_number' => 'GE-REG-'.Str::random(5),
            'fpo_organization_id' => $fpoOrg->id,
            'entry_type' => FpoGateEntry::ENTRY_TYPE_VEHICLE,
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => 'Test Farmer',
            'crop_name' => 'Cotton',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'entry_date_time' => now(),
            'status' => FpoGateEntry::STATUS_REGISTERED,
            'created_by' => $fpoAdmin->id,
        ]);

        // Cannot skip from registered directly to testing_in_progress
        $skipRes = $this->actingAs($fpoAdmin)->post(route('fpo.gate-entries.status', $registeredEntry), [
            'status' => FpoGateEntry::STATUS_TESTING_IN_PROGRESS,
        ]);
        $skipRes->assertSessionHasErrors('status');
        $this->assertSame(FpoGateEntry::STATUS_REGISTERED, $registeredEntry->fresh()->status);

        $entry = FpoGateEntry::create([
            'entry_number' => 'GE-'.Str::random(6),
            'fpo_organization_id' => $fpoOrg->id,
            'entry_type' => FpoGateEntry::ENTRY_TYPE_VEHICLE,
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => 'Test Farmer',
            'crop_name' => 'Cotton',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'entry_date_time' => now(),
            'status' => FpoGateEntry::STATUS_APPROVED,
            'created_by' => $fpoAdmin->id,
        ]);

        // Cannot jump backward from approved -> entered
        $statusRes = $this->actingAs($fpoAdmin)->post(route('fpo.gate-entries.status', $entry), [
            'status' => FpoGateEntry::STATUS_ENTERED,
        ]);
        $this->assertSame(FpoGateEntry::STATUS_APPROVED, $entry->fresh()->status);

        // Cannot re-approve an already approved gate entry (with valid enum payload)
        $approveRes = $this->actingAs($fpoAdmin)->post(route('fpo.approvals.store', $entry), [
            'decision' => 'approved',
        ]);
        $approveRes->assertSessionHasErrors('status');
        $this->assertSame(FpoGateEntry::STATUS_APPROVED, $entry->fresh()->status);

        // Cannot record weightment after approval (with valid field names)
        $weightRes = $this->actingAs($fpoAdmin)->post(route('fpo.weightments.store', $entry), [
            'gross_weight' => 500,
            'tare_weight' => 20,
            'unit' => 'kg',
            'operator_name' => 'Operator',
            'measurement_method' => 'manual',
        ]);
        $weightRes->assertSessionHasErrors('status');
        $this->assertSame(FpoGateEntry::STATUS_APPROVED, $entry->fresh()->status);
    }

    public function test_aud038_sqlite_serialized_write_enforces_begin_immediate_on_disposable_file_db(): void
    {
        $tempPath = storage_path('framework/testing/rem002b_concurrency_'.Str::random(8).'.sqlite');
        @mkdir(dirname($tempPath), 0777, true);
        touch($tempPath);

        try {
            Config::set('database.connections.rem002b_sqlite', [
                'driver' => 'sqlite',
                'database' => $tempPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
            DB::purge('rem002b_sqlite');

            $conn = DB::connection('rem002b_sqlite');
            $conn->statement('CREATE TABLE counters (id INTEGER PRIMARY KEY, val INTEGER NOT NULL)');
            $conn->statement('CREATE TABLE postings (id INTEGER PRIMARY KEY AUTOINCREMENT, ref TEXT UNIQUE NOT NULL, amount INTEGER NOT NULL)');
            $conn->statement('INSERT INTO counters (id, val) VALUES (1, 10)');

            // 1. After-commit callback fires ONLY on commit, NOT on rollback
            $afterCommitLog = [];
            $result = SqliteSerializedWrite::run(function () use ($conn, &$afterCommitLog): int {
                $current = (int) $conn->table('counters')->where('id', 1)->value('val');
                $conn->table('counters')->where('id', 1)->update(['val' => $current + 5]);
                $conn->table('postings')->insert(['ref' => 'POST-1', 'amount' => 5]);
                DB::afterCommit(function () use (&$afterCommitLog): void {
                    $afterCommitLog[] = 'committed-1';
                });

                return $current + 5;
            }, 'rem002b_sqlite');

            $this->assertSame(15, $result);
            $this->assertSame(15, (int) $conn->table('counters')->where('id', 1)->value('val'));
            $this->assertSame(1, $conn->table('postings')->count());
            $this->assertSame(['committed-1'], $afterCommitLog);

            // 2. Rollback on exception leaves no partial state, no after-commit notification, and no open transaction
            try {
                SqliteSerializedWrite::run(function () use ($conn, &$afterCommitLog): void {
                    $conn->table('counters')->where('id', 1)->update(['val' => 999]);
                    $conn->table('postings')->insert(['ref' => 'POST-FAIL', 'amount' => 999]);
                    DB::afterCommit(function () use (&$afterCommitLog): void {
                        $afterCommitLog[] = 'should-not-fire';
                    });
                    throw new \RuntimeException('Simulated failure');
                }, 'rem002b_sqlite');
                $this->fail('Expected RuntimeException was not thrown.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Simulated failure', $e->getMessage());
            }

            $this->assertSame(15, (int) $conn->table('counters')->where('id', 1)->value('val'));
            $this->assertSame(1, $conn->table('postings')->count());
            $this->assertSame(['committed-1'], $afterCommitLog);
            $this->assertFalse($conn->getPdo()->inTransaction());

            // 3. Nested transaction savepoint: inner exception rolls back inner write while outer commits
            SqliteSerializedWrite::run(function () use ($conn, &$afterCommitLog): void {
                $conn->table('counters')->where('id', 1)->update(['val' => 20]);
                try {
                    SqliteSerializedWrite::run(function () use ($conn, &$afterCommitLog): void {
                        $conn->table('postings')->insert(['ref' => 'POST-NESTED-FAIL', 'amount' => 50]);
                        DB::afterCommit(function () use (&$afterCommitLog): void {
                            $afterCommitLog[] = 'nested-rolled-back';
                        });
                        throw new \InvalidArgumentException('Inner savepoint failure');
                    }, 'rem002b_sqlite');
                } catch (\InvalidArgumentException $e) {
                    $this->assertSame('Inner savepoint failure', $e->getMessage());
                }

                DB::afterCommit(function () use (&$afterCommitLog): void {
                    $afterCommitLog[] = 'outer-committed';
                });
            }, 'rem002b_sqlite');

            $this->assertSame(20, (int) $conn->table('counters')->where('id', 1)->value('val'));
            $this->assertSame(1, $conn->table('postings')->count());
            $this->assertSame(['committed-1', 'outer-committed'], $afterCommitLog);

            // 4. External writer holding IMMEDIATE lock blocks concurrent SqliteSerializedWrite::run
            $externalPdo = new \PDO('sqlite:'.$tempPath);
            $externalPdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $externalPdo->exec('PRAGMA busy_timeout = 50');
            $externalPdo->exec('BEGIN IMMEDIATE');

            $conn->getPdo()->exec('PRAGMA busy_timeout = 50');
            try {
                SqliteSerializedWrite::run(function () use ($conn): void {
                    $conn->table('counters')->where('id', 1)->update(['val' => 25]);
                }, 'rem002b_sqlite');
                $this->fail('Expected SQLITE_BUSY lock exception while external IMMEDIATE lock held.');
            } catch (\Throwable $e) {
                $this->assertStringContainsString('locked', strtolower($e->getMessage()));
            } finally {
                $externalPdo->exec('ROLLBACK');
                $externalPdo = null;
            }

            // 5. After external lock releases, SqliteSerializedWrite::run succeeds without duplicate state
            SqliteSerializedWrite::run(function () use ($conn): void {
                $conn->table('counters')->where('id', 1)->update(['val' => 25]);
            }, 'rem002b_sqlite');
            $this->assertSame(25, (int) $conn->table('counters')->where('id', 1)->value('val'));
        } finally {
            DB::disconnect('rem002b_sqlite');
            @unlink($tempPath);
        }
    }

    public function test_aud010_suspended_orgs_deny_policy_access_and_supplier_enquiries_require_auth(): void
    {
        $buyerUser = User::factory()->create(['role' => 'buyer']);
        $buyerOrg = BuyerOrganization::create([
            'name' => 'Suspended Buyer Org',
            'slug' => 'susp-buyer-'.Str::random(5),
            'buyer_type' => 'exporter',
            'contact_email' => $buyerUser->email,
            'contact_phone' => '9800001234',
            'operating_address' => 'Buyer Office',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => BuyerOrganization::STATUS_SUSPENDED,
            'verification_status' => BuyerOrganization::VERIFICATION_VERIFIED,
        ]);
        BuyerMember::create([
            'buyer_organization_id' => $buyerOrg->id,
            'user_id' => $buyerUser->id,
            'role_in_org' => BuyerMember::ROLE_OWNER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $supplierUser = User::factory()->create(['role' => 'supplier']);
        $supplierOrg = SupplierOrganization::create([
            'name' => 'Suspended Supplier Org',
            'slug' => 'susp-supp-'.Str::random(5),
            'category' => 'seeds',
            'authorized_representative_name' => $supplierUser->name,
            'contact_email' => $supplierUser->email,
            'contact_phone' => '9800001235',
            'operating_address' => 'Test Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_SUSPENDED,
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $supplierOrg->id,
            'user_id' => $supplierUser->id,
            'role_in_org' => 'owner',
            'status' => SupplierMember::STATUS_ACTIVE,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-SUSP-'.Str::random(5),
            'buyer_id' => $buyerUser->id,
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $supplierUser->id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $supplierOrg->id,
            'item_type' => 'product',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Buyer Warehouse',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-SUSP-'.Str::random(5),
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyerUser->id,
            'seller_user_id' => $supplierUser->id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $supplierOrg->id,
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 5000,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-SUSP-'.Str::random(5),
            'invoice_id' => $invoice->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyerUser->id,
            'recipient_user_id' => $supplierUser->id,
            'amount' => 1000,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'TXN-SUSP-'.Str::random(6),
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        // Suspended orgs must NOT fall back to personal buyer_id / seller_user_id
        $this->assertFalse($buyerUser->can('view', $po));
        $this->assertFalse($supplierUser->can('view', $po));
        $this->assertFalse($buyerUser->can('view', $invoice));
        $this->assertFalse($supplierUser->can('view', $invoice));
        $this->assertFalse($supplierUser->can('update', $invoice));
        $this->assertFalse($buyerUser->can('submit', $invoice));
        $this->assertFalse($buyerUser->can('view', $payment));
        $this->assertFalse($supplierUser->can('verify', $payment));

        // Suspended FPO org blocks FpoOrganizationPolicy & FpoGateExitPolicy
        $fpoUser = User::factory()->create(['role' => 'fpo']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'Suspended FPO',
            'slug' => 'susp-fpo-'.Str::random(5),
            'organization_type' => 'FPC',
            'registration_number' => 'FPO-SUSP-01',
            'registered_address' => 'Suspended FPO Yard',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => $fpoUser->email,
            'contact_phone' => '9800001243',
            'verification_status' => FpoOrganization::STATUS_SUSPENDED,
            'is_active' => true,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoUser->id,
            'role_in_fpo' => 'admin',
            'status' => FpoMember::STATUS_ACTIVE,
        ]);
        $exit = FpoGateExit::create([
            'exit_number' => 'EX-SUSP-'.Str::random(5),
            'fpo_organization_id' => $fpoOrg->id,
            'movement_type' => FpoGateExit::MOVEMENT_ORDER_DISPATCH,
            'dispatched_quantity' => 100,
            'unit' => 'kg',
            'exit_date_time' => now(),
            'status' => FpoGateExit::STATUS_AUTHORIZED,
            'authorized_by' => $fpoUser->id,
            'authorizer_name' => $fpoUser->name,
            'recorded_by' => $fpoUser->id,
        ]);
        $this->assertFalse($fpoUser->can('view', $fpoOrg));
        $this->assertFalse($fpoUser->can('view', $exit));

        // Public supplier enquiry route requires auth and rejects cross-supplier product_id
        $guestRes = $this->post(route('suppliers.enquiries.store', $supplierOrg->slug), [
            'message' => 'Hello',
        ]);
        $guestRes->assertRedirect(route('login'));

        $activeSuppOwner = User::factory()->create(['role' => 'supplier']);
        $activeSupp = SupplierOrganization::create([
            'name' => 'Active Supp',
            'slug' => 'act-supp-'.Str::random(5),
            'category' => 'seeds',
            'authorized_representative_name' => $activeSuppOwner->name,
            'contact_email' => $activeSuppOwner->email,
            'contact_phone' => '9800001236',
            'operating_address' => 'Test Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        ProductCategory::firstOrCreate(
            ['slug' => 'seeds'],
            ['name' => 'Seeds', 'description' => 'Seed category']
        );
        $mfr = Manufacturer::create([
            'name' => 'Test Mfr Rem002B',
            'slug' => 'test-mfr-rem002b-'.Str::random(5),
            'category' => 'seeds',
            'hq_location' => 'Rajkot, Gujarat',
            'is_verified' => true,
        ]);
        $otherProduct = Product::create([
            'manufacturer_id' => $mfr->id,
            'supplier_organization_id' => $supplierOrg->id,
            'name' => 'Other Seeds',
            'slug' => 'other-seeds-'.Str::random(5),
            'category_slug' => 'seeds',
            'description' => 'Other supplier seeds',
            'unit' => 'kg',
            'stock_quantity' => 10,
            'is_active' => true,
            'is_available' => true,
        ]);
        $crossProductRes = $this->actingAs($buyerUser)->post(route('suppliers.enquiries.store', $activeSupp->slug), [
            'subject' => 'Seed Quote',
            'product_id' => $otherProduct->id,
            'message' => 'Please share a bulk quote for seeds.',
        ]);
        $crossProductRes->assertSessionHasErrors('product_id');
    }

    public function test_aud014_invoice_index_and_buyer_metrics_align_with_active_org_policies(): void
    {
        $user = User::factory()->create(['role' => 'buyer']);
        $activeOrg = BuyerOrganization::create([
            'name' => 'Active Buyer Org',
            'slug' => 'act-buyer-'.Str::random(5),
            'buyer_type' => 'exporter',
            'contact_email' => 'act-buyer@example.com',
            'contact_phone' => '9800001237',
            'operating_address' => 'Active Buyer Office',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => BuyerOrganization::STATUS_ACTIVE,
            'verification_status' => BuyerOrganization::VERIFICATION_VERIFIED,
        ]);
        $suspendedOrg = BuyerOrganization::create([
            'name' => 'Suspended Buyer Org 2',
            'slug' => 'susp-buyer-2-'.Str::random(5),
            'buyer_type' => 'exporter',
            'contact_email' => 'susp-buyer2@example.com',
            'contact_phone' => '9800001238',
            'operating_address' => 'Suspended Buyer Office',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => BuyerOrganization::STATUS_SUSPENDED,
            'verification_status' => BuyerOrganization::VERIFICATION_VERIFIED,
        ]);
        BuyerMember::create([
            'buyer_organization_id' => $activeOrg->id,
            'user_id' => $user->id,
            'role_in_org' => BuyerMember::ROLE_OWNER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);
        BuyerMember::create([
            'buyer_organization_id' => $suspendedOrg->id,
            'user_id' => $user->id,
            'role_in_org' => BuyerMember::ROLE_OWNER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $seller = User::factory()->create(['role' => 'farmer']);
        $poActive = PurchaseOrder::create([
            'po_number' => 'PO-ACT-'.Str::random(5),
            'buyer_id' => $user->id,
            'buyer_organization_id' => $activeOrg->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Wheat',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 25,
            'subtotal' => 2500,
            'total_amount' => 2500,
            'delivery_address' => 'Buyer Warehouse',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
        $poSusp = PurchaseOrder::create([
            'po_number' => 'PO-SUS-'.Str::random(5),
            'buyer_id' => $user->id,
            'buyer_organization_id' => $suspendedOrg->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Rice',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 30,
            'subtotal' => 3000,
            'total_amount' => 3000,
            'delivery_address' => 'Buyer Warehouse',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $invActive = Invoice::create([
            'invoice_number' => 'INV-ACT-VISIBLE',
            'purchase_order_id' => $poActive->id,
            'buyer_id' => $user->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Wheat',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 25,
            'subtotal' => 2500,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 2500,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);
        $invSusp = Invoice::create([
            'invoice_number' => 'INV-SUSP-HIDDEN',
            'purchase_order_id' => $poSusp->id,
            'buyer_id' => $user->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Rice',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 30,
            'subtotal' => 3000,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 3000,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        $res = $this->actingAs($user)->get(route('invoices.index'));
        $res->assertOk();
        $res->assertSee('INV-ACT-VISIBLE');
        $res->assertDontSee('INV-SUSP-HIDDEN');

        $provider = app(BuyerMetricsProvider::class);
        $authorizedOrgs = $provider->authorizedOrganizationsFor($user);
        $this->assertTrue($authorizedOrgs->contains('id', $activeOrg->id));
        $this->assertFalse($authorizedOrgs->contains('id', $suspendedOrg->id));
    }

    public function test_aud015_offboarding_does_not_reassign_unscoped_or_other_org_records(): void
    {
        $owner = User::factory()->create(['role' => 'supplier']);
        $staff = User::factory()->create(['role' => 'supplier']);

        $suppA = SupplierOrganization::create([
            'name' => 'Supplier A',
            'slug' => 'supp-a-'.Str::random(5),
            'category' => 'seeds',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => '9800001239',
            'operating_address' => 'Test Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        $suppB = SupplierOrganization::create([
            'name' => 'Supplier B',
            'slug' => 'supp-b-'.Str::random(5),
            'category' => 'seeds',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => '9800001240',
            'operating_address' => 'Test Addr B',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create([
            'supplier_organization_id' => $suppA->id,
            'user_id' => $owner->id,
            'role_in_org' => 'owner',
            'status' => SupplierMember::STATUS_ACTIVE,
        ]);
        $staffMemberA = SupplierMember::create([
            'supplier_organization_id' => $suppA->id,
            'user_id' => $staff->id,
            'role_in_org' => 'manager',
            'status' => SupplierMember::STATUS_ACTIVE,
        ]);

        $unscopedAdvisory = Advisory::create([
            'ticket_number' => 'ADV-UNSCOPED-1',
            'crop_slug' => 'cotton',
            'farmer_name' => 'Farmer X',
            'farmer_phone' => '9800001111',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Pest',
            'ai_diagnosis_title' => 'Pest',
            'ai_diagnosis_description' => 'Desc',
            'ai_recommended_solution' => 'Sol',
            'status' => 'escalated',
            'assigned_officer_id' => $staff->id,
        ]);

        $orgBPo = PurchaseOrder::create([
            'po_number' => 'PO-ORGB-1',
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'seller_user_id' => $staff->id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $suppB->id,
            'item_type' => 'product',
            'item_description' => 'Seeds',
            'quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 10,
            'subtotal' => 500,
            'total_amount' => 500,
            'delivery_address' => 'Buyer Warehouse',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        app(OrganizationMembershipService::class)->updateSupplierMembership(
            $staffMemberA,
            null,
            SupplierMember::STATUS_INACTIVE,
            $owner,
            'Scope check'
        );

        // Unscoped advisory must NOT be swept by Org A offboarding
        $this->assertSame($staff->id, $unscopedAdvisory->fresh()->assigned_officer_id);

        // Historical pending scan for Org A must NOT include Org B's PO
        $log = MembershipOffboardingAuditLog::where('membership_id', $staffMemberA->id)->latest('id')->firstOrFail();
        $poIds = $log->pending_items_summary['historical_pending']['purchase_orders']['ids'] ?? [];
        $this->assertNotContains($orgBPo->id, $poIds);
    }

    public function test_aud016_and_aud024_non_demo_mode_hides_sample_data_and_blocks_preview_admin_key(): void
    {
        Config::set('app.env', 'local');
        Config::set('app.demo_mode', false);
        Config::set('app.demo_admin_enabled', false);
        Config::set('app.preview_admin_key', 'token-abc-123');

        Advisory::create([
            'ticket_number' => 'ADV-DEMO-LEAK',
            'crop_slug' => 'cotton',
            'farmer_name' => 'Demo Farmer',
            'farmer_phone' => '9800002222',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Sample',
            'ai_diagnosis_title' => 'Sample',
            'ai_diagnosis_description' => 'Desc',
            'ai_recommended_solution' => 'Sol',
            'status' => 'ai_analyzed',
        ]);

        $homeRes = $this->get(route('home'));
        $homeRes->assertOk();
        $homeRes->assertDontSee('Architectural Prototype');
        $homeRes->assertDontSee('Sample Gujarat Data');
        $homeRes->assertDontSee('Run Demonstration AI Scan');

        $advHubRes = $this->get(route('advisory.index'));
        $advHubRes->assertOk();
        $advHubRes->assertDontSee('Fast Demo Test Cases');
        $advHubRes->assertDontSee('Suresh Patel');

        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'nonprod.admin@nxtperson.test',
            'password' => Hash::make('StrongRealPass#99'),
        ]);

        // With APP_DEMO_MODE=false even in local env, preview_admin_key cannot bypass password hash
        $bypassRes = $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'wrong-password',
            'admin_key' => 'token-abc-123',
        ]);
        $bypassRes->assertSessionHasErrors('login');
        $this->assertGuest();

        // Real password succeeds
        $okRes = $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'StrongRealPass#99',
        ]);
        $okRes->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($admin);

        // Demo role switching to admin is blocked when APP_DEMO_MODE=false
        $switchRes = $this->post(route('demo.switch-role'), ['role' => 'admin']);
        $switchRes->assertStatus(403);

        // Logout clears preview_admin_authorized
        session(['preview_admin_authorized' => true]);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse(session()->has('preview_admin_authorized'));
    }

    public function test_aud017_notification_image_urls_are_sanitized_in_popup_and_buyer_notifications(): void
    {
        $popupSource = file_get_contents(resource_path('views/components/realtime-notification-popup.blade.php'));
        $this->assertNotFalse($popupSource);
        $this->assertStringContainsString("const safeImageUrl = sanitizeUrl(notif.image_url, '');", $popupSource);
        $this->assertStringContainsString('toastImg.src = safeImageUrl;', $popupSource);

        $buyer = User::factory()->create(['role' => 'buyer']);
        $buyer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ProduceAvailableNotification',
            'data' => [
                'title' => 'Unsafe Image Test',
                'image_url' => 'javascript:alert(1)',
                'view_url' => 'javascript:alert(2)',
            ],
        ]);
        $buyer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ProduceAvailableNotification',
            'data' => [
                'title' => 'Safe Image Test',
                'image_url' => '/images/crops/cotton.jpg',
                'view_url' => '/buyer/marketplace?lot=1',
            ],
        ]);

        $res = $this->actingAs($buyer)->get(route('buyer.notifications'));
        $res->assertOk();
        $res->assertDontSee('javascript:alert(1)', false);
        $res->assertDontSee('javascript:alert(2)', false);
        $res->assertSee('/images/crops/cotton.jpg', false);
        $res->assertSee('/buyer/marketplace?lot=1', false);
    }

    public function test_aud010_and_aud014_invoice_show_isolates_advance_payments_and_buyer_view_data_isolates_orgs(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $sellerA = User::factory()->create(['role' => 'farmer']);
        $sellerB = User::factory()->create(['role' => 'farmer']);

        $orgA = BuyerOrganization::create([
            'name' => 'Buyer Org A',
            'slug' => 'buyer-org-a-'.Str::random(5),
            'buyer_type' => 'exporter',
            'contact_email' => 'org-a@example.com',
            'contact_phone' => '9800001251',
            'operating_address' => 'Org A Office',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => BuyerOrganization::STATUS_ACTIVE,
            'verification_status' => BuyerOrganization::VERIFICATION_VERIFIED,
        ]);
        $orgB = BuyerOrganization::create([
            'name' => 'Buyer Org B',
            'slug' => 'buyer-org-b-'.Str::random(5),
            'buyer_type' => 'exporter',
            'contact_email' => 'org-b@example.com',
            'contact_phone' => '9800001252',
            'operating_address' => 'Org B Office',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => BuyerOrganization::STATUS_ACTIVE,
            'verification_status' => BuyerOrganization::VERIFICATION_VERIFIED,
        ]);
        BuyerMember::create([
            'buyer_organization_id' => $orgA->id,
            'user_id' => $buyer->id,
            'role_in_org' => BuyerMember::ROLE_OWNER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);
        BuyerMember::create([
            'buyer_organization_id' => $orgB->id,
            'user_id' => $buyer->id,
            'role_in_org' => BuyerMember::ROLE_OWNER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $poSellerA = PurchaseOrder::create([
            'po_number' => 'PO-SELA-'.Str::random(5),
            'buyer_id' => $buyer->id,
            'buyer_organization_id' => $orgA->id,
            'seller_user_id' => $sellerA->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Warehouse A',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
        $poSellerB = PurchaseOrder::create([
            'po_number' => 'PO-SELB-'.Str::random(5),
            'buyer_id' => $buyer->id,
            'buyer_organization_id' => $orgB->id,
            'seller_user_id' => $sellerB->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Wheat',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 30,
            'subtotal' => 3000,
            'total_amount' => 3000,
            'delivery_address' => 'Warehouse B',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $invA = Invoice::create([
            'invoice_number' => 'INV-SELA-01',
            'purchase_order_id' => $poSellerA->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $sellerA->id,
            'seller_type' => 'farmer',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 5000,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        $advSelA = CommercialPayment::create([
            'payment_number' => 'ADV-FOR-SELA',
            'invoice_id' => null,
            'purchase_order_id' => $poSellerA->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $sellerA->id,
            'amount' => 1000,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-SELA-1',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
        ]);
        // Negative compensating refund fully consumes ADV-FOR-SELA -> must NOT appear as allocatable
        CommercialPayment::create([
            'payment_number' => 'REF-FOR-SELA',
            'parent_payment_id' => $advSelA->id,
            'invoice_id' => null,
            'purchase_order_id' => $poSellerA->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $sellerA->id,
            'amount' => -1000,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-REF-SELA-1',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
        ]);
        CommercialPayment::create([
            'payment_number' => 'ADV-FOR-SELA-2',
            'invoice_id' => null,
            'purchase_order_id' => $poSellerA->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $sellerA->id,
            'amount' => 500,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-SELA-2',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
        ]);
        CommercialPayment::create([
            'payment_number' => 'ADV-FOR-SELB',
            'invoice_id' => null,
            'purchase_order_id' => $poSellerB->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $sellerB->id,
            'amount' => 2000,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-SELB-1',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
        ]);

        $showRes = $this->actingAs($sellerA)->get(route('invoices.show', $invA));
        $showRes->assertOk();
        $showRes->assertSee('ADV-FOR-SELA-2');
        $showRes->assertDontSee('ADV-FOR-SELA<');
        $showRes->assertDontSee('ADV-FOR-SELB');

        // BuyerMetricsProvider::viewData scoped to Org A must NOT include Org B's PO
        $req = \Illuminate\Http\Request::create('/buyer/dashboard', 'GET', ['org' => $orgA->id]);
        $viewData = app(BuyerMetricsProvider::class)->viewData($buyer, $req);
        $visiblePoNumbers = $viewData['recentOrders']->pluck('po_number')->all();
        $this->assertContains($poSellerA->po_number, $visiblePoNumbers);
        $this->assertNotContains($poSellerB->po_number, $visiblePoNumbers);
    }

    public function test_aud015_fpo_offboarding_handles_produce_reservations_and_advisory_blocks_suspended_and_phone_idor(): void
    {
        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoStaff = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'Offboard FPO',
            'slug' => 'offboard-fpo-'.Str::random(5),
            'organization_type' => 'FPC',
            'registration_number' => 'FPO-OFF-01',
            'registered_address' => 'Rajkot Yard',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => $fpoAdmin->email,
            'contact_phone' => '9800001260',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoAdmin->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN,
            'status' => FpoMember::STATUS_ACTIVE,
        ]);
        $staffMember = FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoStaff->id,
            'role_in_fpo' => FpoMember::ROLE_STAFF,
            'status' => FpoMember::STATUS_ACTIVE,
        ]);

        // Must not crash on produce_lots.fpo_organization_id
        app(OrganizationMembershipService::class)->updateFpoMembership(
            $staffMember,
            null,
            FpoMember::STATUS_INACTIVE,
            $fpoAdmin,
            'FPO reservation scan test'
        );
        $this->assertSame(FpoMember::STATUS_INACTIVE, $staffMember->fresh()->status);

        // Advisory owned by farmer1 must NOT be accessible by another user even if farmer_phone matches otherUser->phone
        $farmer1 = User::factory()->create(['role' => 'farmer', 'phone' => '9876500001']);
        $otherUser = User::factory()->create(['role' => 'farmer', 'phone' => '9876500009']);
        $suspendedUser = User::factory()->create(['role' => 'farmer', 'status' => 'suspended']);

        $adv = Advisory::create([
            'ticket_number' => 'ADV-IDOR-001',
            'crop_slug' => 'cotton',
            'farmer_id' => $farmer1->id,
            'farmer_name' => $farmer1->name,
            'farmer_phone' => '9876500009',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Leaf spots',
            'ai_diagnosis_title' => 'Spot',
            'ai_diagnosis_description' => 'Desc',
            'ai_recommended_solution' => 'Sol',
            'status' => 'ai_analyzed',
        ]);

        $this->actingAs($otherUser)->get(route('advisory.show', $adv->ticket_number))->assertStatus(403);
        $this->actingAs($farmer1)->get(route('advisory.show', $adv->ticket_number))->assertOk();

        $advSuspended = Advisory::create([
            'ticket_number' => 'ADV-SUSP-001',
            'crop_slug' => 'cotton',
            'farmer_id' => $suspendedUser->id,
            'farmer_name' => $suspendedUser->name,
            'farmer_phone' => '9876500002',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Leaf spots',
            'ai_diagnosis_title' => 'Spot',
            'ai_diagnosis_description' => 'Desc',
            'ai_recommended_solution' => 'Sol',
            'status' => 'ai_analyzed',
        ]);
        $this->actingAs($suspendedUser)->get(route('advisory.show', $advSuspended->ticket_number))->assertStatus(403);
    }
}
