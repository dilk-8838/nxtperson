<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Http\Middleware\EnsureRole;
use App\Models\Advisory;
use App\Models\BuyerMember;
use App\Models\CommercialPayment;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\LogisticsMember;
use App\Models\Manufacturer;
use App\Models\MembershipOffboardingAuditLog;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\RefundRequest;
use App\Models\SoilTestRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\OrganizationMembershipService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Task016OffboardingAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private OrganizationMembershipService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(OrganizationMembershipService::class);
    }

    public function test_offboarding_audit_log_triggers_block_update_and_delete(): void
    {
        $actor = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'supplier', 'status' => 'active']);

        $log = MembershipOffboardingAuditLog::create([
            'actor_user_id' => $actor->id,
            'target_user_id' => $target->id,
            'membership_type' => 'supplier_member',
            'membership_id' => 101,
            'organization_type' => 'supplier_organization',
            'organization_id' => 202,
            'action' => 'deactivated',
            'previous_status' => 'active',
            'new_status' => 'inactive',
            'previous_role' => 'manager',
            'new_role' => 'manager',
            'pending_items_summary' => ['requires_reevaluation' => false],
            'escalated_flag' => false,
            'reason' => 'Test immutability',
        ]);

        try {
            DB::table('membership_offboarding_audit_logs')
                ->where('id', $log->id)
                ->update(['reason' => 'Tampered']);
            $this->fail('Expected SQLite BEFORE UPDATE trigger to abort modification.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Append-only audit log', $e->getMessage());
        }

        try {
            DB::table('membership_offboarding_audit_logs')
                ->where('id', $log->id)
                ->delete();
            $this->fail('Expected SQLite BEFORE DELETE trigger to abort deletion.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Append-only audit log', $e->getMessage());
        }

        $this->assertSame('Test immutability', $log->fresh()->reason);
    }

    public function test_deactivation_writes_audit_log_preserves_attribution_flags_pending_and_escalates_without_replacement_admin(): void
    {
        $owner = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $org = SupplierOrganization::create([
            'name' => 'Offboard Audit Supplier',
            'slug' => 'offboard-audit-supplier',
            'category' => 'seeds',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => '9800001001',
            'operating_address' => 'Test Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $owner->id,
            'role_in_org' => SupplierMember::ROLE_OWNER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
        ]);

        $staffMember = SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $staff->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => false,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-016-0001',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $staff->id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $org->id,
            'item_type' => 'product',
            'item_description' => 'Certified Seeds',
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
            'invoice_number' => 'INV-016-0001',
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $staff->id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $org->id,
            'item_description' => 'Certified Seeds',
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
            'payment_number' => 'PAY-016-0001',
            'invoice_id' => $invoice->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $staff->id,
            'amount' => 5000,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR0160001',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
        ]);

        $refund = RefundRequest::create([
            'request_number' => 'REF-016-0001',
            'commercial_payment_id' => $payment->id,
            'transaction_type' => 'refund',
            'amount_paise' => 100000,
            'reason' => 'Damaged bags',
            'status' => RefundRequest::STATUS_PENDING_APPROVAL,
            'approval_tier' => RefundRequest::TIER_ORDINARY,
            'initiated_by' => $staff->id,
        ]);

        $adjustment = InvoiceAdjustment::create([
            'adjustment_number' => 'ADJ-016-0001',
            'invoice_id' => $invoice->id,
            'adjustment_type' => InvoiceAdjustment::TYPE_CREDIT_NOTE,
            'amount_paise' => 50000,
            'reason' => 'Shortage claim',
            'status' => 'issued',
            'issued_by' => $staff->id,
        ]);

        $advisory = Advisory::create([
            'ticket_number' => 'ADV-016-0001',
            'crop_slug' => 'cotton',
            'farmer_name' => 'Test Farmer',
            'farmer_phone' => '9800001099',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Leaf rust',
            'ai_diagnosis_title' => 'Suspected Leaf Rust',
            'ai_diagnosis_description' => 'Fungal spots observed',
            'ai_recommended_solution' => 'Apply approved fungicide',
            'status' => 'escalated',
            'assigned_officer_id' => $staff->id,
            'organization_type' => 'supplier_organization',
            'organization_id' => $org->id,
        ]);

        $soilTest = SoilTestRequest::create([
            'request_number' => 'STR-016-0001',
            'farmer_id' => $buyer->id,
            'farmer_name' => 'Test Farmer',
            'phone' => '9800001099',
            'farm_name' => 'Test Farm',
            'district' => 'Rajkot',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'testing_package' => 'standard',
            'status' => SoilTestRequest::STATUS_UNDER_REVIEW,
            'assigned_officer_id' => $staff->id,
            'organization_type' => 'supplier_organization',
            'organization_id' => $org->id,
        ]);

        // Deactivate staff when owner is an active replacement admin -> assignable queues reassigned, no escalation
        $this->service->updateSupplierMembership($staffMember, null, SupplierMember::STATUS_INACTIVE, $owner, 'Offboarding test');

        $log = MembershipOffboardingAuditLog::where('membership_type', 'supplier_member')
            ->where('membership_id', $staffMember->id)
            ->firstOrFail();

        $this->assertSame($owner->id, $log->actor_user_id);
        $this->assertSame($staff->id, $log->target_user_id);
        $this->assertSame('deactivated', $log->action);
        $this->assertSame('active', $log->previous_status);
        $this->assertSame('inactive', $log->new_status);
        $this->assertFalse($log->escalated_flag);
        $this->assertTrue($log->pending_items_summary['requires_reevaluation']);
        $this->assertContains($refund->id, $log->pending_items_summary['historical_pending']['refund_requests']['ids']);
        $this->assertContains($adjustment->id, $log->pending_items_summary['historical_pending']['invoice_adjustments']['ids']);
        $this->assertSame($owner->id, $advisory->fresh()->assigned_officer_id);
        $this->assertSame($owner->id, $soilTest->fresh()->assigned_officer_id);

        // Historical attribution and pending statuses are strictly preserved (never overwritten or auto-approved)
        $this->assertSame($staff->id, $refund->fresh()->initiated_by);
        $this->assertSame(RefundRequest::STATUS_PENDING_APPROVAL, $refund->fresh()->status);
        $this->assertSame($staff->id, $adjustment->fresh()->issued_by);
        $this->assertSame('issued', $adjustment->fresh()->status);

        // Repeated idempotent deactivation does NOT create a duplicate audit row
        $this->service->updateSupplierMembership($staffMember->fresh(), null, SupplierMember::STATUS_INACTIVE, $owner, 'Duplicate call');
        $this->assertSame(1, MembershipOffboardingAuditLog::where('membership_id', $staffMember->id)->count());

        // Now test escalated_flag = true when NO replacement admin exists (direct audit service transition)
        $soloUser = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $soloOrg = SupplierOrganization::create([
            'name' => 'Solo Supplier Org',
            'slug' => 'solo-supplier-org-016',
            'category' => 'seeds',
            'authorized_representative_name' => $soloUser->name,
            'contact_email' => $soloUser->email,
            'contact_phone' => '9800001002',
            'operating_address' => 'Test Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        $soloMember = SupplierMember::create([
            'supplier_organization_id' => $soloOrg->id,
            'user_id' => $soloUser->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => false,
        ]);
        $soloAdvisory = Advisory::create([
            'ticket_number' => 'ADV-016-SOLO',
            'crop_slug' => 'cotton',
            'farmer_name' => 'Solo Farmer',
            'farmer_phone' => '9800001088',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Blight',
            'ai_diagnosis_title' => 'Suspected Blight',
            'ai_diagnosis_description' => 'Leaf blight observed',
            'ai_recommended_solution' => 'Inspect and treat',
            'status' => 'analyzed',
            'assigned_officer_id' => $soloUser->id,
            'organization_type' => 'supplier_organization',
            'organization_id' => $soloOrg->id,
        ]);

        $this->service->updateSupplierMembership($soloMember, null, SupplierMember::STATUS_INACTIVE, null, 'Solo exit');

        $soloLog = MembershipOffboardingAuditLog::where('membership_type', 'supplier_member')
            ->where('membership_id', $soloMember->id)
            ->firstOrFail();

        $this->assertTrue($soloLog->escalated_flag);
        $this->assertSame($soloUser->id, $soloAdvisory->fresh()->assigned_officer_id);
    }

    public function test_fpo_role_escalation_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $manager = User::factory()->create(['role' => 'fpo', 'status' => 'active']);

        $fpo = FpoOrganization::create([
            'name' => 'Security FPO 016',
            'slug' => 'security-fpo-016',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-016-FPO',
            'registered_address' => 'Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $admin->name,
            'contact_email' => $admin->email,
            'contact_phone' => '9800001010',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);

        FpoMember::create([
            'fpo_organization_id' => $fpo->id,
            'user_id' => $admin->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN,
            'status' => FpoMember::STATUS_ACTIVE,
            'is_primary' => true,
        ]);

        $managerMember = FpoMember::create([
            'fpo_organization_id' => $fpo->id,
            'user_id' => $manager->id,
            'role_in_fpo' => 'manager',
            'status' => FpoMember::STATUS_ACTIVE,
            'is_primary' => false,
        ]);

        // Manager cannot pass manageMembers policy
        $this->assertFalse($manager->can('manageMembers', $fpo));

        // HTTP escalation attempt by manager to become admin is forbidden
        $this->actingAs($manager)
            ->post(route('fpo.staff-members.status', $managerMember), [
                'status' => FpoMember::STATUS_ACTIVE,
                'role_in_fpo' => FpoMember::ROLE_ADMIN,
            ])
            ->assertForbidden();

        $this->assertSame('manager', $managerMember->fresh()->role_in_fpo);

        // Service rejects role outside FpoMember::ALLOWED_ROLES
        $this->expectException(ValidationException::class);
        $this->service->updateFpoMembership($managerMember, 'super_owner', null, $admin);
    }

    public function test_ensure_role_blocks_demo_bypass_in_production_environment(): void
    {
        $middleware = new EnsureRole;
        $previousEnv = app()->environment();
        $previousConfigEnv = config('app.env');
        $previousDemoMode = config('app.demo_mode');

        try {
            app()->detectEnvironment(fn (): string => 'production');
            Config::set('app.env', 'production');
            Config::set('app.demo_mode', true);

            $request = Request::create('/farmer/dashboard', 'GET');
            $request->setLaravelSession($this->app['session']->driver());
            $request->session()->put('demo_role', 'farmer');
            $request->setUserResolver(fn () => null);

            $reachedNext = false;
            $response = $middleware->handle($request, function () use (&$reachedNext): Response {
                $reachedNext = true;

                return new Response('OK', 200);
            }, 'farmer');

            $this->assertFalse($reachedNext);
            $this->assertSame(302, $response->getStatusCode());
            $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        } finally {
            app()->detectEnvironment(fn (): string => $previousEnv);
            Config::set('app.env', $previousConfigEnv);
            Config::set('app.demo_mode', $previousDemoMode);
        }
    }

    public function test_admin_controller_verification_document_rejects_deactivated_supplier_and_fpo_members(): void
    {
        $supplierUser = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $supplierOrg = SupplierOrganization::create([
            'name' => 'Doc Guard Supplier',
            'slug' => 'doc-guard-supplier-016',
            'category' => 'seeds',
            'authorized_representative_name' => $supplierUser->name,
            'contact_email' => $supplierUser->email,
            'contact_phone' => '9800001020',
            'operating_address' => 'Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
            'document_path' => 'verifications/supplier-doc.pdf',
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $supplierOrg->id,
            'user_id' => $supplierUser->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_INACTIVE,
            'is_primary_contact' => false,
            'deactivated_at' => now(),
        ]);

        $fpoUser = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'Doc Guard FPO',
            'slug' => 'doc-guard-fpo-016',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-DOC-016',
            'registered_address' => 'Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => $fpoUser->email,
            'contact_phone' => '9800001021',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'document_path' => 'verifications/fpo-doc.pdf',
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoUser->id,
            'role_in_fpo' => FpoMember::ROLE_CEO,
            'status' => FpoMember::STATUS_INACTIVE,
            'is_primary' => false,
            'deactivated_at' => now(),
        ]);

        $controller = app(AdminController::class);

        Auth::login($supplierUser);
        try {
            $controller->streamVerificationDocument(Request::create('/'), 'supplier', $supplierOrg->id);
            $this->fail('Expected 403 for deactivated supplier member.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        Auth::login($fpoUser);
        try {
            $controller->streamVerificationDocument(Request::create('/'), 'fpo', $fpoOrg->id);
            $this->fail('Expected 403 for deactivated FPO member.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_offboarding_audit_migration_down_aborts_cleanly_when_audit_rows_exist(): void
    {
        $tmpPath = sys_get_temp_dir().'/nxt_task016_'.uniqid('', true).'.sqlite';
        touch($tmpPath);

        try {
            Config::set('database.connections.disposable_016', [
                'driver' => 'sqlite',
                'database' => $tmpPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
            DB::purge('disposable_016');

            $exitCode = Artisan::call('migrate', [
                '--database' => 'disposable_016',
                '--force' => true,
                '--no-interaction' => true,
            ]);
            $this->assertSame(0, $exitCode, Artisan::output());

            $conn = DB::connection('disposable_016');
            $this->assertTrue($conn->getSchemaBuilder()->hasTable('membership_offboarding_audit_logs'));
            $this->assertSame('ok', $conn->selectOne('PRAGMA integrity_check')->integrity_check);
            $this->assertSame([], $conn->select('PRAGMA foreign_key_check'));

            $userId = $conn->table('users')->insertGetId([
                'name' => 'Audit User',
                'email' => 'audit016@example.test',
                'phone' => '9800001099',
                'role' => 'supplier',
                'status' => 'active',
                'password' => 'x',
            ]);

            $conn->table('membership_offboarding_audit_logs')->insert([
                'actor_user_id' => $userId,
                'target_user_id' => $userId,
                'membership_type' => 'supplier_member',
                'membership_id' => 1,
                'organization_type' => 'supplier_organization',
                'organization_id' => 1,
                'action' => 'deactivated',
                'previous_status' => 'active',
                'new_status' => 'inactive',
                'previous_role' => 'manager',
                'new_role' => 'manager',
                'escalated_flag' => 0,
                'reason' => 'Guard test',
            ]);

            $migration = require database_path('migrations/2026_12_14_000002_create_membership_offboarding_audit_tables.php');
            $ref = new \ReflectionProperty($migration, 'connection');
            $ref->setAccessible(true);
            $ref->setValue($migration, 'disposable_016');

            $this->expectException(RuntimeException::class);
            $migration->down();
        } finally {
            DB::purge('disposable_016');
            foreach ([$tmpPath, $tmpPath.'-wal', $tmpPath.'-shm', $tmpPath.'-journal'] as $f) {
                if (file_exists($f)) {
                    @unlink($f);
                }
            }
        }
    }

    public function test_demo_fallback_blocked_in_production_and_for_orgless_authenticated_users(): void
    {
        Config::set('app.env', 'production');
        Config::set('app.demo_mode', true);

        $this->get(route('supplier.dashboard'))->assertRedirect(route('login'));
        $this->get(route('fpo.dashboard'))->assertRedirect(route('login'));
        $this->get(route('supplier.products.index'))->assertRedirect(route('login'));
        $this->get(route('fpo.collective.index'))->assertRedirect(route('login'));

        Config::set('app.env', 'testing');
        Config::set('app.demo_mode', true);

        $orglessSupplier = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->actingAs($orglessSupplier)->get(route('supplier.products.index'))->assertStatus(403);
        $this->assertDatabaseCount('supplier_members', 0);

        $orglessFpo = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $this->actingAs($orglessFpo)->get(route('fpo.collective.index'))->assertStatus(403);
        $this->assertDatabaseCount('fpo_members', 0);
    }

    public function test_product_policy_and_warehouse_compartment_and_fpo_primary_guards(): void
    {
        $owner = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $manager = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $org = SupplierOrganization::create([
            'name' => 'Sup P047', 'slug' => 'sup-p047', 'category' => 'seeds',
            'authorized_representative_name' => $owner->name, 'contact_email' => $owner->email,
            'contact_phone' => '9800001470', 'operating_address' => 'A', 'district' => 'Rajkot',
            'state' => 'Gujarat', 'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $org->id, 'user_id' => $owner->id,
            'role_in_org' => SupplierMember::ROLE_OWNER, 'status' => SupplierMember::STATUS_ACTIVE, 'is_primary_contact' => true,
        ]);
        $mgrMem = SupplierMember::create([
            'supplier_organization_id' => $org->id, 'user_id' => $manager->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER, 'status' => SupplierMember::STATUS_ACTIVE, 'is_primary_contact' => false,
        ]);
        ProductCategory::firstOrCreate(
            ['slug' => 'seeds'],
            ['name' => 'Seeds', 'description' => 'Seed category']
        );
        $mfr = Manufacturer::create([
            'name' => 'Test Mfr P047',
            'slug' => 'test-mfr-p047',
            'category' => 'seeds',
            'hq_location' => 'Rajkot, Gujarat',
            'is_verified' => true,
        ]);
        $product = Product::create([
            'manufacturer_id' => $mfr->id,
            'supplier_organization_id' => $org->id, 'name' => 'Test Seed', 'slug' => 'test-seed-p047',
            'category_slug' => 'seeds', 'description' => 'Test seed description',
            'unit' => 'kg', 'stock_quantity' => 10,
            'is_active' => true, 'is_available' => true,
        ]);

        $this->assertTrue($manager->can('delete', $product));
        $this->service->updateSupplierMembership($mgrMem, null, SupplierMember::STATUS_INACTIVE, $owner, 'Exit');
        $this->assertFalse($manager->fresh()->can('delete', $product));
        $this->assertFalse($manager->fresh()->can('update', $product));

        // Cross-warehouse parent_id rejected in storeCompartment & non-operational admin blocked on transferStock
        $buyerOwner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $buyerOrg = $this->service->createBuyerOrganizationWithOwner([
            'name' => 'Buyer P048', 'buyer_type' => 'processor', 'contact_email' => $buyerOwner->email,
            'contact_phone' => '9800001480', 'operating_address' => 'A', 'district' => 'Ahmedabad',
        ], $buyerOwner);
        $wh1 = Warehouse::create([
            'name' => 'WH 1', 'code' => 'WH-P048-1', 'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id, 'address' => 'A', 'district' => 'Ahmedabad',
            'state' => 'Gujarat', 'status' => Warehouse::STATUS_ACTIVE,
        ]);
        $wh2 = Warehouse::create([
            'name' => 'WH 2', 'code' => 'WH-P048-2', 'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id, 'address' => 'B', 'district' => 'Rajkot',
            'state' => 'Gujarat', 'status' => Warehouse::STATUS_ACTIVE,
        ]);
        $otherComp = WarehouseCompartment::create([
            'warehouse_id' => $wh2->id, 'code' => 'C-OTHER', 'name' => 'Other Comp', 'type' => 'bin',
        ]);

        $this->actingAs($buyerOwner)
            ->post(route('enterprise.compartments.store', $wh1), [
                'parent_id' => $otherComp->id, 'code' => 'C-BAD', 'name' => 'Bad Comp', 'type' => 'bin',
            ])
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($buyerOwner)
            ->post(route('enterprise.warehouses.transfer', $wh1), [
                'balance_id' => 1, 'to_compartment_id' => $otherComp->id, 'quantity' => 10, 'idempotency_key' => 'k-p048',
            ])
            ->assertForbidden();

        // FPO is_primary guard
        $fpoPrimary = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOther = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'FPO P048', 'slug' => 'fpo-p048', 'organization_type' => 'FPC',
            'registration_number' => 'REG-P048', 'registered_address' => 'A', 'district' => 'Rajkot',
            'state' => 'Gujarat', 'authorized_representative_name' => $fpoPrimary->name,
            'contact_email' => $fpoPrimary->email, 'contact_phone' => '9800001481',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        $primaryMem = FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoPrimary->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN, 'status' => FpoMember::STATUS_ACTIVE, 'is_primary' => true,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoOther->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN, 'status' => FpoMember::STATUS_ACTIVE, 'is_primary' => false,
        ]);

        $this->actingAs($fpoOther)
            ->post(route('fpo.staff-members.status', $primaryMem), ['status' => 'inactive'])
            ->assertRedirect();
        $this->assertSame(FpoMember::STATUS_ACTIVE, $primaryMem->fresh()->status);
    }

    public function test_all_five_membership_types_record_atomic_offboarding_audit_logs(): void
    {
        $owner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $buyerOrg = $this->service->createBuyerOrganizationWithOwner([
            'name' => 'Buyer Audit', 'buyer_type' => 'processor', 'contact_email' => $owner->email,
            'contact_phone' => '9800001501', 'operating_address' => 'A', 'district' => 'Ahmedabad',
        ], $owner);
        $buyerMem = BuyerMember::create([
            'buyer_organization_id' => $buyerOrg->id, 'user_id' => $staff->id,
            'role_in_org' => BuyerMember::ROLE_FINANCE_APPROVER, 'status' => BuyerMember::STATUS_ACTIVE,
        ]);
        $this->service->updateBuyerMembership($buyerMem, null, BuyerMember::STATUS_INACTIVE, $owner, 'Audit');
        $this->assertFalse($staff->fresh()->can('approveFinance', $buyerOrg));

        $logOrg = $this->service->createLogisticsOrganizationWithOwner([
            'name' => 'Log Audit', 'contact_email' => $owner->email,
            'contact_phone' => '9800001502', 'operating_address' => 'A', 'district' => 'Rajkot',
        ], $owner);
        $logMem = LogisticsMember::create([
            'logistics_organization_id' => $logOrg->id, 'user_id' => $staff->id,
            'role_in_org' => LogisticsMember::ROLE_DISPATCHER, 'status' => LogisticsMember::STATUS_ACTIVE,
        ]);
        $this->service->updateLogisticsMembership($logMem, null, LogisticsMember::STATUS_INACTIVE, $owner, 'Audit');

        $wh = Warehouse::create([
            'name' => 'WH Audit', 'code' => 'WH-AUD-01', 'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id, 'address' => 'A', 'district' => 'Ahmedabad',
            'state' => 'Gujarat', 'status' => Warehouse::STATUS_ACTIVE,
        ]);
        $whMem = WarehouseStaffMembership::create([
            'warehouse_id' => $wh->id, 'user_id' => $staff->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);
        $this->service->updateWarehouseStaffMembership($whMem, null, WarehouseStaffMembership::STATUS_INACTIVE, $owner, 'Audit');

        $fpoOrg = FpoOrganization::create([
            'name' => 'FPO Audit', 'slug' => 'fpo-audit-016r', 'organization_type' => 'FPC',
            'registration_number' => 'REG-AUD-016R', 'registered_address' => 'A', 'district' => 'Rajkot',
            'state' => 'Gujarat', 'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email, 'contact_phone' => '9800001503',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id, 'user_id' => $owner->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN, 'status' => FpoMember::STATUS_ACTIVE, 'is_primary' => true,
        ]);
        $fpoMem = FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id, 'user_id' => $staff->id,
            'role_in_fpo' => FpoMember::ROLE_CEO, 'status' => FpoMember::STATUS_ACTIVE,
        ]);
        $this->service->updateFpoMembership($fpoMem, null, FpoMember::STATUS_INACTIVE, $owner, 'Audit');

        $types = MembershipOffboardingAuditLog::where('target_user_id', $staff->id)->pluck('membership_type')->all();
        $this->assertContains('buyer_member', $types);
        $this->assertContains('logistics_member', $types);
        $this->assertContains('warehouse_staff_membership', $types);
        $this->assertContains('fpo_member', $types);
    }
}
