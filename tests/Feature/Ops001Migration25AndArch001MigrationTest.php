<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Ops001Migration25AndArch001MigrationTest extends TestCase
{
    public function test_migration_25_creates_unique_index_when_no_duplicates_and_rejects_future_duplicates(): void
    {
        $workDir = storage_path('app/ops001_m25_clean_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'clean.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000004_add_officer_and_org_scoping_to_advisories_and_soil_tests');

            [$ratingId, $userA, $userB] = $this->seedRatingAndTwoReporters();

            DB::table('rating_reports')->insert([
                ['rating_id' => $ratingId, 'reported_by' => $userA, 'reason' => 'Spam', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()],
                ['rating_id' => $ratingId, 'reported_by' => $userB, 'reason' => 'Abuse', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()],
            ]);

            $migration = require database_path('migrations/2026_12_08_000005_add_unique_rating_reports_index.php');
            $migration->up();

            $this->assertSame(2, DB::table('rating_reports')->count());

            $this->expectException(QueryException::class);
            DB::table('rating_reports')->insert([
                'rating_id' => $ratingId,
                'reported_by' => $userA,
                'reason' => 'Duplicate attempt',
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_25_aborts_on_duplicate_pairs_without_modifying_records(): void
    {
        $workDir = storage_path('app/ops001_m25_dup_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'dup.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000004_add_officer_and_org_scoping_to_advisories_and_soil_tests');

            [$ratingId, $userA, $userB] = $this->seedRatingAndTwoReporters();

            $dupId1 = DB::table('rating_reports')->insertGetId([
                'rating_id' => $ratingId,
                'reported_by' => $userA,
                'reason' => 'First report',
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $dupId2 = DB::table('rating_reports')->insertGetId([
                'rating_id' => $ratingId,
                'reported_by' => $userA,
                'reason' => 'Second conflicting report',
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $validId = DB::table('rating_reports')->insertGetId([
                'rating_id' => $ratingId,
                'reported_by' => $userB,
                'reason' => 'Valid separate report',
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $beforeRows = DB::table('rating_reports')
                ->orderBy('id')
                ->get()
                ->map(fn ($row): array => (array) $row)
                ->all();
            $beforeCount = DB::table('rating_reports')->count();

            $migration = require database_path('migrations/2026_12_08_000005_add_unique_rating_reports_index.php');

            try {
                $migration->up();
                $this->fail('Expected RuntimeException for duplicate rating_reports pairs.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString("rating_id={$ratingId}", $e->getMessage());
                $this->assertStringContainsString("reported_by={$userA}", $e->getMessage());
                $this->assertStringContainsString("ids=[{$dupId1},{$dupId2}]", $e->getMessage());
            }

            // All 3 records (both duplicates and the valid report) remain completely unchanged
            $afterRows = DB::table('rating_reports')
                ->orderBy('id')
                ->get()
                ->map(fn ($row): array => (array) $row)
                ->all();
            $afterCount = DB::table('rating_reports')->count();

            $this->assertSame($beforeCount, $afterCount);
            $this->assertSame($beforeRows, $afterRows);

            // Unique index was NOT created
            $indexes = DB::select("PRAGMA index_list('rating_reports')");
            $indexNames = array_map(fn ($idx) => $idx->name, $indexes);
            $this->assertNotContains('uq_rating_reports_rating_user', $indexNames);
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_arch001_migration_26_preserves_historical_reservations_evidence_and_enforces_append_only_triggers(): void
    {
        $workDir = storage_path('app/ops001_m26_arch001_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'arch001.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000005_add_unique_rating_reports_index');

            $farmerId = DB::table('users')->insertGetId([
                'name' => 'Farmer Hist',
                'email' => 'farmer.hist@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'farmer',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $buyerId = DB::table('users')->insertGetId([
                'name' => 'Buyer Hist',
                'email' => 'buyer.hist@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'buyer',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $lotId = DB::table('produce_lots')->insertGetId([
                'lot_number' => 'LOT-HIST-001',
                'farmer_id' => $farmerId,
                'crop_slug' => 'wheat',
                'variety' => 'Lokwan',
                'quantity' => 500,
                'unit' => 'kg',
                'quantity_in_kg' => 500,
                'available_quantity_kg' => 300,
                'reserved_quantity_kg' => 200,
                'district' => 'Anand',
                'pincode' => '388001',
                'harvest_date' => now()->toDateString(),
                'status' => 'inventory_available',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $states = ['pending', 'confirmed', 'cancelled', 'fulfilled'];
            $resIds = [];
            foreach ($states as $i => $state) {
                $resIds[$state] = DB::table('produce_reservations')->insertGetId([
                    'reservation_number' => 'RES-HIST-'.($i + 1),
                    'produce_lot_id' => $lotId,
                    'buyer_id' => $buyerId,
                    'quantity_kg' => 25,
                    'price_per_kg' => 50,
                    'total_price' => 1250,
                    'status' => $state,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $evidenceId = DB::table('delivery_evidences')->insertGetId([
                'transaction_type' => 'App\\Models\\ProduceReservation',
                'transaction_id' => $resIds['confirmed'],
                'uploaded_by' => $farmerId,
                'evidence_category' => 'delivery_proof',
                'storage_disk' => 'local',
                'storage_path' => 'delivery-evidence/hist-proof.jpg',
                'original_filename' => 'hist-proof.jpg',
                'mime_type' => 'image/jpeg',
                'file_size' => 1024,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Run Migration 26 (ARCH-001)
            $migration26 = require database_path('migrations/2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables.php');
            $migration26->up();

            // Historical reservations preserved with 0 verified quantities and no accidental fulfillment
            foreach ($states as $state) {
                $row = DB::table('produce_reservations')->where('id', $resIds[$state])->first();
                $this->assertNotNull($row);
                $this->assertSame($state, $row->status);
                $this->assertEquals(0.0, (float) $row->accepted_quantity_kg);
                $this->assertEquals(0.0, (float) $row->rejected_quantity_kg);
                $this->assertEquals(0.0, (float) $row->quarantined_quantity_kg);
                $this->assertNull($row->fulfilled_at);
            }

            // Existing delivery evidence preserved
            $this->assertDatabaseHas('delivery_evidences', ['id' => $evidenceId, 'original_filename' => 'hist-proof.jpg']);

            // Append-only trigger on delivery_evidences blocks UPDATE and DELETE
            try {
                DB::table('delivery_evidences')->where('id', $evidenceId)->update(['notes' => 'tamper']);
                $this->fail('Expected append-only trigger to block delivery_evidences UPDATE.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }

            try {
                DB::table('delivery_evidences')->where('id', $evidenceId)->delete();
                $this->fail('Expected append-only trigger to block delivery_evidences DELETE.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('cannot be deleted', $e->getMessage());
            }

            // Append-only trigger on produce_reservation_verifications blocks UPDATE and DELETE
            $verId = DB::table('produce_reservation_verifications')->insertGetId([
                'produce_reservation_id' => $resIds['confirmed'],
                'delivery_evidence_id' => $evidenceId,
                'submitted_by' => $farmerId,
                'verified_by' => $buyerId,
                'idempotency_key' => 'arch001-mig-test-1',
                'accepted_quantity_kg' => 25,
                'rejected_quantity_kg' => 0,
                'quarantined_quantity_kg' => 0,
                'verification_outcome' => 'accepted',
                'verified_at' => now(),
                'created_at' => now(),
            ]);

            try {
                DB::table('produce_reservation_verifications')->where('id', $verId)->update(['notes' => 'tamper']);
                $this->fail('Expected append-only trigger to block produce_reservation_verifications UPDATE.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }

            try {
                DB::table('produce_reservation_verifications')->where('id', $verId)->delete();
                $this->fail('Expected append-only trigger to block produce_reservation_verifications DELETE.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('cannot be deleted', $e->getMessage());
            }
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    protected function bootDisposableSqlite(string $dbPath): void
    {
        touch($dbPath);
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $dbPath);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    protected function runMigrationsUpTo(string $targetBaseName): void
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        foreach ($files as $file) {
            $base = pathinfo($file, PATHINFO_FILENAME);
            $migration = require $file;
            $migration->up();
            if ($base === $targetBaseName) {
                break;
            }
        }
    }

    /**
     * @return array{int, int, int}
     */
    protected function seedRatingAndTwoReporters(): array
    {
        $userA = DB::table('users')->insertGetId([
            'name' => 'Reporter A',
            'email' => 'reporter.a.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'buyer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $userB = DB::table('users')->insertGetId([
            'name' => 'Reporter B',
            'email' => 'reporter.b.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'farmer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ratingId = DB::table('ratings')->insertGetId([
            'reviewer_id' => $userA,
            'target_type' => 'App\\Models\\User',
            'target_id' => $userB,
            'transaction_type' => 'App\\Models\\ProduceReservation',
            'transaction_id' => 1,
            'overall_rating' => 5,
            'status' => 'published',
            'is_verified' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$ratingId, $userA, $userB];
    }
}
