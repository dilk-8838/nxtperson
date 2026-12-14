<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\Dispute;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Policies\BuyerOrganizationPolicy;
use App\Policies\DisputePolicy;
use App\Policies\LogisticsOrganizationPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\WarehousePolicy;
use App\Services\OrganizationMembershipService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class Ops001GlobalAuthorizationAndRevocationTest extends TestCase
{
    public function test_suspended_user_is_immediately_blocked_across_http_routes_api_and_direct_policies(): void
    {
        $workDir = storage_path('app/ops001_task014_http_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'task014_http.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runAllMigrations();

            $buyer = User::create([
                'name' => 'Active Buyer',
                'email' => 'buyer.t14.'.uniqid().'@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'buyer',
                'status' => 'active',
            ]);
            $seller = User::create([
                'name' => 'Active Seller',
                'email' => 'seller.t14.'.uniqid().'@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'supplier',
                'status' => 'active',
            ]);

            $orgService = app(OrganizationMembershipService::class);
            $org = $orgService->createBuyerOrganizationWithOwner([
                'name' => 'T14 Buyer Org',
                'buyer_type' => 'processor',
                'contact_email' => 'org.t14@example.test',
                'contact_phone' => '9876543210',
                'operating_address' => 'Anand',
                'district' => 'Anand',
                'state' => 'Gujarat',
            ], $buyer);

            $warehouse = Warehouse::create([
                'name' => 'T14 WH',
                'code' => 'WH-T14-'.uniqid(),
                'owner_buyer_org_id' => $org->id,
                'operator_buyer_org_id' => $org->id,
                'district' => 'Anand',
                'state' => 'Gujarat',
                'address' => 'Anand',
                'status' => 'active',
            ]);

            $po = PurchaseOrder::create([
                'po_number' => 'PO-T14-'.uniqid(),
                'buyer_id' => $buyer->id,
                'buyer_organization_id' => $org->id,
                'seller_user_id' => $seller->id,
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 10,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 1000,
                'total_amount' => 1000,
                'delivery_address' => 'Anand',
                'delivery_district' => 'Anand',
                'status' => PurchaseOrder::STATUS_CONFIRMED,
                'payment_status' => 'unpaid',
            ]);

            $invoice = Invoice::create([
                'invoice_number' => 'INV-T14-'.uniqid(),
                'purchase_order_id' => $po->id,
                'buyer_id' => $buyer->id,
                'seller_user_id' => $seller->id,
                'item_description' => 'Seed',
                'quantity' => 10,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 1000,
                'total_amount' => 1000,
                'status' => 'issued',
                'issue_date' => '2026-12-10',
                'due_date' => '2026-12-20',
            ]);

            $dispute = Dispute::create([
                'dispute_number' => 'DSP-T14-'.uniqid(),
                'purchase_order_id' => $po->id,
                'raised_by' => $buyer->id,
                'current_level' => 1,
                'category' => 'quality',
                'status' => Dispute::STATUS_OPEN,
                'claimed_amount_paise' => 5000,
                'sla_due_at' => now()->addDays(2),
            ]);

            $paymentId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-T14-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoice->id,
                'purchase_order_id' => $po->id,
                'payer_user_id' => $buyer->id,
                'recipient_user_id' => $seller->id,
                'amount' => '500.00',
                'payment_method' => 'offline_cash',
                'payment_date' => '2026-12-10',
                'status' => 'verified',
                'verified_by' => $seller->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $refundId = DB::table('refund_requests')->insertGetId([
                'request_number' => 'RFR-T14-1',
                'commercial_payment_id' => $paymentId,
                'transaction_type' => 'refund',
                'amount_paise' => 1000,
                'reason' => 'T14 fixture',
                'status' => 'pending_approval',
                'approval_tier' => 'ordinary',
                'initiated_by' => $buyer->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $shipmentId = DB::table('shipments')->insertGetId([
                'shipment_number' => 'SHP-T14-1',
                'purchase_order_id' => $po->id,
                'transporter_name' => 'Fast',
                'vehicle_number' => 'GJ01AB1234',
                'driver_name' => 'Raju',
                'driver_phone' => '9876543210',
                'status' => 'delivered',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $grnId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-T14-1',
                'purchase_order_id' => $po->id,
                'shipment_id' => $shipmentId,
                'warehouse_id' => $warehouse->id,
                'status' => 'finalized',
                'created_by' => $buyer->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $returnId = DB::table('purchase_order_returns')->insertGetId([
                'return_number' => 'RET-T14-1',
                'idempotency_key' => 'ret-t14-1',
                'purchase_order_id' => $po->id,
                'shipment_id' => $shipmentId,
                'goods_receipt_note_id' => $grnId,
                'warehouse_id' => $warehouse->id,
                'item_description' => 'Damaged',
                'custody_owner_type' => 'buyer',
                'custody_owner_id' => $buyer->id,
                'returned_quantity' => 1,
                'status' => 'authorized',
                'return_reason' => 'Damaged',
                'requested_by' => $buyer->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 1. Active user retains authorized HTTP access
            $this->actingAs($buyer)->get('/enterprise')->assertOk();
            $this->actingAs($buyer)->get('/invoices')->assertOk();
            $this->actingAs($buyer)->get("/invoices/{$invoice->id}")->assertOk();
            $this->actingAs($buyer)->get('/advisory/history')->assertOk();

            // 2. Suspend user globally (simulating existing authenticated session)
            $buyer->update(['status' => 'suspended']);
            $suspended = $buyer->fresh();

            // 3. Suspended user is denied (403) across role-protected, auth-only, enterprise, finance, GRN, return, dispute & API routes
            $this->actingAs($suspended)->get('/buyer/dashboard')->assertForbidden();
            $this->actingAs($suspended)->get('/enterprise')->assertForbidden();
            $this->actingAs($suspended)->get("/enterprise/warehouses/{$warehouse->id}")->assertForbidden();
            $this->actingAs($suspended)->get('/invoices')->assertForbidden();
            $this->actingAs($suspended)->get("/invoices/{$invoice->id}")->assertForbidden();
            $this->actingAs($suspended)->get('/advisory/history')->assertForbidden();
            $this->actingAs($suspended)->getJson('/api/parcels/1')->assertForbidden();

            $paymentsBefore = DB::table('commercial_payments')->count();
            $this->actingAs($suspended)->post("/invoices/{$invoice->id}/payments", [
                'amount' => '100.00',
                'payment_method' => 'offline_cash',
                'payment_date' => '2026-12-10',
            ])->assertForbidden();
            $this->assertSame($paymentsBefore, DB::table('commercial_payments')->count());

            $refundsBefore = DB::table('refund_requests')->count();
            $this->actingAs($suspended)->post("/payments/{$paymentId}/refund-requests", [
                'amount' => 100,
                'reason' => 'Unauthorized attempt',
            ])->assertForbidden();
            $this->assertSame($refundsBefore, DB::table('refund_requests')->count());

            $this->actingAs($suspended)->post("/orders/{$po->id}/returns", [
                'returned_quantity' => 1,
                'return_reason' => 'Unauthorized',
            ])->assertForbidden();
            $this->actingAs($suspended)->post("/refund-requests/{$refundId}/approve")->assertForbidden();
            $this->actingAs($suspended)->get("/returns/{$returnId}")->assertForbidden();
            $this->actingAs($suspended)->post("/grns/{$grnId}/post-ledger")->assertForbidden();
            $this->actingAs($suspended)->post("/disputes/{$dispute->id}/propose", [
                'proposed_amount' => 10,
            ])->assertForbidden();

            // 4. Direct Policy & Gate checks reject suspended user
            $this->assertFalse(Gate::forUser($suspended)->allows('view', $po));
            $this->assertFalse(app(PurchaseOrderPolicy::class)->view($suspended, $po));
            $this->assertFalse(app(PurchaseOrderPolicy::class)->cancel($suspended, $po));
            $this->assertFalse(app(BuyerOrganizationPolicy::class)->procure($suspended, $org));
            $this->assertFalse(app(WarehousePolicy::class)->view($suspended, $warehouse));
            $this->assertFalse(app(DisputePolicy::class)->view($suspended, $dispute));

            // 5. Public routes & logout remain functional
            $this->get('/')->assertOk();
            $this->actingAs($suspended)->post('/logout')->assertRedirect();

            // 6. Historical attribution remains preserved
            $this->assertSame($seller->id, (int) DB::table('commercial_payments')->where('id', $paymentId)->value('verified_by'));
            $this->assertSame($buyer->id, (int) DB::table('purchase_orders')->where('id', $po->id)->value('buyer_id'));
        } finally {
            app(\App\Services\SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_purchase_order_isolation_multi_org_membership_and_stale_session_context(): void
    {
        $workDir = storage_path('app/ops001_task014_po_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'task014_po.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runAllMigrations();

            $owner = User::create([
                'name' => 'Owner T14',
                'email' => 'owner.po.t14.'.uniqid().'@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'buyer',
                'status' => 'active',
            ]);
            $emp = User::create([
                'name' => 'Emp T14',
                'email' => 'emp.po.t14.'.uniqid().'@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'buyer',
                'status' => 'active',
            ]);
            $seller = User::create([
                'name' => 'Seller T14',
                'email' => 'seller.po.t14.'.uniqid().'@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'supplier',
                'status' => 'active',
            ]);

            $orgService = app(OrganizationMembershipService::class);
            $orgA = $orgService->createBuyerOrganizationWithOwner([
                'name' => 'Org A T14',
                'buyer_type' => 'processor',
                'contact_email' => 'orga@example.test',
                'contact_phone' => '9876543210',
                'operating_address' => 'Anand',
                'district' => 'Anand',
                'state' => 'Gujarat',
            ], $owner);
            $orgB = $orgService->createBuyerOrganizationWithOwner([
                'name' => 'Org B T14',
                'buyer_type' => 'exporter',
                'contact_email' => 'orgb@example.test',
                'contact_phone' => '9876543211',
                'operating_address' => 'Surat',
                'district' => 'Surat',
                'state' => 'Gujarat',
            ], $owner);

            $memA = BuyerMember::create([
                'buyer_organization_id' => $orgA->id,
                'user_id' => $emp->id,
                'role_in_org' => BuyerMember::ROLE_PROCUREMENT_OFFICER,
                'status' => BuyerMember::STATUS_ACTIVE,
            ]);
            BuyerMember::create([
                'buyer_organization_id' => $orgB->id,
                'user_id' => $emp->id,
                'role_in_org' => BuyerMember::ROLE_PROCUREMENT_OFFICER,
                'status' => BuyerMember::STATUS_ACTIVE,
            ]);

            // Org-owned PO where $emp is recorded as historical buyer_id
            $orgPoA = PurchaseOrder::create([
                'po_number' => 'PO-ORGA-'.uniqid(),
                'buyer_id' => $emp->id,
                'buyer_organization_id' => $orgA->id,
                'seller_user_id' => $seller->id,
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Org A Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'delivery_address' => 'Anand',
                'delivery_district' => 'Anand',
                'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                'payment_status' => 'unpaid',
            ]);

            // Genuine personal PO where buyer_organization_id is null
            $personalPo = PurchaseOrder::create([
                'po_number' => 'PO-PERS-'.uniqid(),
                'buyer_id' => $emp->id,
                'buyer_organization_id' => null,
                'seller_user_id' => $seller->id,
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Personal Seed',
                'quantity' => 2,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 200,
                'total_amount' => 200,
                'delivery_address' => 'Anand',
                'delivery_district' => 'Anand',
                'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                'payment_status' => 'unpaid',
            ]);

            $poPolicy = app(PurchaseOrderPolicy::class);
            $orgPolicy = app(BuyerOrganizationPolicy::class);

            $this->assertTrue($poPolicy->view($emp, $orgPoA));
            $this->assertTrue($poPolicy->cancel($emp, $orgPoA));
            $this->assertTrue($orgPolicy->procure($emp, $orgB));

            // Deactivate membership in Org A only
            $orgService->updateBuyerMembership($memA, null, BuyerMember::STATUS_INACTIVE);
            $empFresh = $emp->fresh();

            // Former member loses Org A PO access despite historical buyer_id, even with stale session keys
            $this->assertFalse($poPolicy->view($empFresh, $orgPoA->fresh()));
            $this->assertFalse($poPolicy->cancel($empFresh, $orgPoA->fresh()));
            $this->assertFalse($poPolicy->participateInDispute($empFresh, $orgPoA->fresh()));
            $this->assertFalse($orgPolicy->procure($empFresh, $orgA->fresh()));
            $this->actingAs($empFresh)
                ->withSession(['demo_role' => 'buyer', 'preview_admin_authorized' => true])
                ->get("/orders/{$orgPoA->id}")
                ->assertForbidden();

            // Genuine personal PO access remains valid, and Org B membership remains usable
            $this->assertTrue($poPolicy->view($empFresh, $personalPo));
            $this->assertTrue($poPolicy->cancel($empFresh, $personalPo));
            $this->assertTrue($orgPolicy->procure($empFresh, $orgB->fresh()));

            // Global suspension blocks BOTH orgs and personal PO
            $empFresh->update(['status' => 'suspended']);
            $empSuspended = $empFresh->fresh();
            $this->assertFalse($orgPolicy->procure($empSuspended, $orgA->fresh()));
            $this->assertFalse($orgPolicy->procure($empSuspended, $orgB->fresh()));
            $this->assertFalse($poPolicy->view($empSuspended, $personalPo));
            $this->assertFalse(app(LogisticsOrganizationPolicy::class)->view($empSuspended, new \App\Models\LogisticsOrganization()));

            // Historical buyer_id on orgPoA remains preserved
            $this->assertSame($emp->id, (int) DB::table('purchase_orders')->where('id', $orgPoA->id)->value('buyer_id'));
        } finally {
            app(\App\Services\SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    protected function bootDisposableSqlite(string $dbPath): void
    {
        touch($dbPath);
        DB::purge('sqlite');
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $dbPath);
        Config::set('database.connections.sqlite.foreign_key_constraints', true);
        DB::reconnect('sqlite');
        DB::statement('PRAGMA foreign_keys = ON');
    }

    protected function runAllMigrations(): void
    {
        $migrator = app('migrator');
        $migrator->setConnection('sqlite');
        if (! $migrator->repositoryExists()) {
            $migrator->getRepository()->createRepository();
        }
        $migrator->run([database_path('migrations')]);
    }
}
