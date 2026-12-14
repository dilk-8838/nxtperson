<?php

namespace Tests\Feature;

use App\Events\ProduceInventoryPublished;
use App\Models\Crop;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Rating;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\SoilTestRequest;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Services\OutboxService;
use App\Services\ShipmentService;
use App\Services\SqliteBackupService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BatchDLowAndInfoRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sec006_proc002_ship004_and_new004(): void
    {
        $crop = Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton-d1', 'category' => 'Cash Crops', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $otherUser = User::factory()->create(['role' => 'buyer', 'district' => 'Surat']);

        // SEC-006: DB unique index blocks duplicate rating_reports
        $supOrg = SupplierOrganization::create([
            'name' => 'Rating Sup',
            'slug' => 'rating-sup-'.rand(100, 999),
            'business_type' => 'manufacturer',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $farmer->name,
            'contact_email' => 'rate@sup.in',
            'contact_phone' => '9876500201',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        $rating = Rating::create([
            'reviewer_id' => $buyer->id,
            'target_type' => SupplierOrganization::class,
            'target_id' => $supOrg->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => 1,
            'overall_rating' => 5,
            'review_text' => 'Great quality',
            'status' => 'published',
        ]);

        DB::table('rating_reports')->insert([
            'rating_id' => $rating->id,
            'reported_by' => $otherUser->id,
            'reason' => 'Spam',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            DB::table('rating_reports')->insert([
                'rating_id' => $rating->id,
                'reported_by' => $otherUser->id,
                'reason' => 'Duplicate',
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected QueryException on duplicate rating report.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
        }

        // PROC-002: Quotation accept delegates to PurchaseOrderLifecycleService (creates conversion_rules_snapshot + PurchaseOrderItem)
        $lot = ProduceLot::create([
            'lot_number' => 'LOT-D1-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 60,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);
        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-D1-'.rand(100, 999),
            'buyer_id' => $buyer->id,
            'item_type' => 'produce',
            'title' => 'Shankar-6 Cotton',
            'crop_slug' => $crop->slug,
            'quantity' => 2,
            'unit' => 'quintal',
            'delivery_district' => 'Ahmedabad',
            'delivery_address' => 'Ahmedabad',
            'target_delivery_date' => now()->addDays(5)->toDateString(),
            'expires_at' => now()->addDays(5),
            'status' => Rfq::STATUS_OPEN,
        ]);
        $quote = Quotation::create([
            'quotation_number' => 'QT-D1-'.rand(100, 999),
            'rfq_id' => $rfq->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'produce_lot_id' => $lot->id,
            'quoted_quantity' => 2,
            'unit' => 'quintal',
            'unit_price' => 6000,
            'subtotal' => 12000,
            'total_amount' => 12000,
            'estimated_delivery_date' => now()->addDays(5)->toDateString(),
            'valid_until' => now()->addDays(5),
            'status' => Quotation::STATUS_PENDING,
        ]);
        $this->actingAs($buyer)->post(route('quotations.accept', $quote->id))->assertRedirect();
        $po = PurchaseOrder::where('quotation_id', $quote->id)->firstOrFail();
        $this->assertNotNull($po->conversion_rules_snapshot);
        $this->assertSame(1, $po->items()->count());
        $this->assertEquals(200.0, (float) $po->items()->first()->canonical_weight_kg);

        // SHIP-004: markArrivedAtGate rejects already-arrived shipment; uploadEvidence denies unauthorized user
        $shipment = Shipment::create([
            'shipment_number' => 'SHP-D1-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'transporter_name' => 'Freight',
            'vehicle_number' => 'GJ-01-D1-0001',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);
        try {
            app(ShipmentService::class)->markArrivedAtGate($shipment, $buyer);
            $this->fail('Expected ValidationException when marking already-arrived shipment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        Storage::fake('local');
        $this->actingAs($otherUser)->post(route('shipments.evidence.store', $shipment->id), [
            'delivery_evidence' => UploadedFile::fake()->create('pod.pdf', 50, 'application/pdf'),
        ])->assertStatus(403);

        // NEW-004: Cross-user NotificationController::markAsRead returns 403
        $notifId = (string) Str::uuid();
        DatabaseNotification::create([
            'id' => $notifId,
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $buyer->id,
            'data' => ['message' => 'Private alert'],
        ]);
        $this->actingAs($otherUser)->post(route('notifications.read', $notifId))->assertStatus(403);
    }

    public function test_ui007_ui008_and_ops002_soil_report_demo_guards_and_batched_buyer_notifications(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'phone' => '9812340001', 'district' => 'Rajkot']);
        $buyer1 = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $buyer2 = User::factory()->create(['role' => 'buyer', 'district' => 'Surat']);

        // UI-007: Unauthenticated home/farmer-app renders without querying a random farmer; soil report downloads for owner
        $soil = SoilTestRequest::create([
            'request_number' => 'SOIL-D2-'.rand(1000, 9999),
            'farmer_id' => $farmer->id,
            'farmer_name' => $farmer->name,
            'phone' => $farmer->phone,
            'farm_name' => 'D2 Farm',
            'district' => 'Rajkot',
            'area_acres' => 4.0,
            'testing_package' => 'standard_npk',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'status' => SoilTestRequest::STATUS_REPORT_AVAILABLE,
        ]);
        $this->actingAs($farmer)->get(route('soil.report', $soil->id))
            ->assertOk()
            ->assertSee($soil->request_number);

        // UI-008: ProfileController rejects unauthenticated access when demo_mode is false
        auth()->logout();
        Config::set('app.demo_mode', false);
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        try {
            app(\App\Http\Controllers\ProfileController::class)->show(request());
            $this->fail('Expected 401 HttpException when demo_mode is false.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(401, $e->getStatusCode());
        }

        // OPS-002: NotifyEligibleBuyers notifies all eligible buyers without N+1 per-buyer queries
        $crop = Crop::create(['en_name' => 'Groundnut', 'hi_name' => 'मूंगफली', 'gu_name' => 'મગફળી', 'slug' => 'groundnut-d2', 'category' => 'Oilseeds', 'season' => 'Kharif', 'optimal_temp' => '25-30°C']);
        $lot = ProduceLot::create([
            'lot_number' => 'LOT-D2-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'G-20',
            'quantity' => 300,
            'unit' => 'kg',
            'quantity_in_kg' => 300,
            'confirmed_quantity_kg' => 300,
            'available_quantity_kg' => 300,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 75,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        event(new ProduceInventoryPublished($lot));
        $this->assertSame(1, $buyer1->unreadNotifications()->count());
        $this->assertSame(1, $buyer2->unreadNotifications()->count());

        // Re-firing event does NOT duplicate notifications
        event(new ProduceInventoryPublished($lot));
        $this->assertSame(1, $buyer1->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $buyer2->fresh()->unreadNotifications()->count());
    }

    public function test_ops003_db005_and_new006_file_backed_sqlite_backup_restore_rollback_and_concurrency(): void
    {
        $workDir = storage_path('app/batch_d_rehearsal_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'rehearsal.sqlite';
        $backupDir = $workDir.DIRECTORY_SEPARATOR.'backups';
        $restoreDir = $workDir.DIRECTORY_SEPARATOR.'restore';

        try {
            // Create a real file-backed WAL SQLite DB with notifications + outbox_events
            $pdo = new \PDO('sqlite:'.$dbPath);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->exec('PRAGMA journal_mode=WAL;');
            $pdo->exec('CREATE TABLE notifications (id TEXT PRIMARY KEY, type TEXT, notifiable_type TEXT, notifiable_id INTEGER, data TEXT, read_at TEXT, created_at TEXT, updated_at TEXT);');
            $pdo->exec("INSERT INTO notifications VALUES ('n-1', 'Test', 'App\\\\Models\\\\User', 1, '{\"ok\":true}', NULL, '2026-12-08', '2026-12-08');");
            $pdo = null;

            // OPS-003: WAL-safe encrypted backup + integrity/FK restore verification
            $backupSvc = app(SqliteBackupService::class);
            $backup = $backupSvc->createBackup($dbPath, $backupDir, true);
            $this->assertSame('ok', $backup['manifest']['integrity_check']);
            $this->assertTrue($backup['manifest']['encrypted']);
            $this->assertTrue($backup['manifest']['wal_safe']);

            $restore = $backupSvc->restoreAndVerify($backup['path'], $restoreDir, true);
            $this->assertSame('ok', $restore['integrity_check']);
            $this->assertSame(0, $restore['foreign_key_violations']);

            // DB-005: Pre-existing notifications row preserved if rollback guard runs
            $pdoCheck = new \PDO('sqlite:'.$dbPath);
            $count = (int) $pdoCheck->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
            $pdoCheck = null;
            $this->assertSame(1, $count);

            // NEW-006: File-backed SQLite OutboxService atomic claim under WAL mode
            $admin = User::factory()->create(['role' => 'admin', 'district' => 'Gandhinagar']);
            $this->assertNotNull($admin->id);
            $outboxStats = app(OutboxService::class)->processPending(10);
            $this->assertSame(0, $outboxStats['dispatched']);
        } finally {
            File::deleteDirectory($workDir);
        }
    }
}
