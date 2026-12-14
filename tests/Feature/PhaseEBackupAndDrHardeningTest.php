<?php

namespace Tests\Feature;

use App\Services\SqliteBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PhaseEBackupAndDrHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_streaming_encryption_key_rotation_staged_restore_and_rpo_monitoring(): void
    {
        $workDir = storage_path('app/phase_e_dr_test_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $sourceDb = $workDir.DIRECTORY_SEPARATOR.'source.sqlite';
        $backupDir = $workDir.DIRECTORY_SEPARATOR.'backups';
        $targetDb = $workDir.DIRECTORY_SEPARATOR.'restored_live.sqlite';

        try {
            $pdo = new \PDO('sqlite:'.$sourceDb);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->exec('PRAGMA journal_mode=WAL;');
            $pdo->exec('CREATE TABLE ledger_items (id INTEGER PRIMARY KEY, code TEXT NOT NULL);');
            $pdo->exec("INSERT INTO ledger_items (code) VALUES ('LOT-001'), ('LOT-002');");
            $pdo = null;

            $oldKey = 'base64:'.base64_encode(random_bytes(32));
            $newKey = 'base64:'.base64_encode(random_bytes(32));
            Config::set('app.key', $oldKey);
            Config::set('app.previous_keys', []);

            Storage::fake('offsite_replica');
            Config::set('filesystems.disks.offsite_replica', [
                'driver' => 'local',
                'root' => $workDir.DIRECTORY_SEPARATOR.'offsite',
            ]);

            $svc = app(SqliteBackupService::class);
            $backup = $svc->createBackup($sourceDb, $backupDir, true, 'offsite_replica');

            $this->assertSame('stream_aes_256_gcm_v1', $backup['manifest']['encryption_format']);
            $this->assertNotEmpty($backup['manifest']['key_fingerprint']);
            $this->assertNotNull($backup['manifest']['replicated_to']);
            Storage::disk('offsite_replica')->assertExists($backup['manifest']['replicated_to']['path']);

            // Simulate APP_KEY rotation: old key moved to APP_PREVIOUS_KEYS
            Config::set('app.key', $newKey);
            Config::set('app.previous_keys', [$oldKey]);

            $verify = $svc->restoreAndVerify($backup['path'], $workDir.DIRECTORY_SEPARATOR.'verify', true);
            $this->assertSame('ok', $verify['integrity_check']);
            $this->assertSame(0, $verify['foreign_key_violations']);

            // Pre-existing target DB + stale WAL/SHM sidecars are safely replaced with rollback backup
            file_put_contents($targetDb, 'stale-db-content');
            file_put_contents($targetDb.'-wal', 'stale-wal');
            file_put_contents($targetDb.'-shm', 'stale-shm');

            $restored = $svc->restoreToTarget($backup['path'], $targetDb, true);
            $this->assertSame('ok', $restored['integrity_check']);
            $this->assertNotNull($restored['rollback_backup_path']);
            $this->assertFileExists($restored['rollback_backup_path']);
            $this->assertFileDoesNotExist($targetDb.'-wal');
            $this->assertFileDoesNotExist($targetDb.'-shm');

            $checkPdo = new \PDO('sqlite:'.$targetDb);
            $count = (int) $checkPdo->query('SELECT COUNT(*) FROM ledger_items')->fetchColumn();
            $checkPdo = null;
            $this->assertSame(2, $count);

            // RPO check passes for fresh backup, breaches when manifest timestamp is aged > rpo_hours
            $rpoOk = $svc->checkRpoStatus($backupDir);
            $this->assertSame('ok', $rpoOk['status']);

            $manifestData = json_decode((string) file_get_contents($backup['manifest_path']), true);
            $manifestData['created_at'] = now()->subHours(8)->toIso8601String();
            file_put_contents($backup['manifest_path'], json_encode($manifestData, JSON_PRETTY_PRINT));

            $rpoBreach = $svc->checkRpoStatus($backupDir);
            $this->assertSame('breach', $rpoBreach['status']);
            $this->assertSame('rpo_exceeded', $rpoBreach['reason']);
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    public function test_insecure_replica_endpoint_rejected_and_db_independent_webhook_alert_fires(): void
    {
        $workDir = storage_path('app/phase_e_dr_fail_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $sourceDb = $workDir.DIRECTORY_SEPARATOR.'source.sqlite';
        $backupDir = $workDir.DIRECTORY_SEPARATOR.'backups';

        try {
            $pdo = new \PDO('sqlite:'.$sourceDb);
            $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY);');
            $pdo = null;

            Config::set('agritech.backup.require_tls_in_transit', true);
            Config::set('agritech.backup.alert_webhook_url', 'https://alerts.example.test/dr');
            Config::set('filesystems.disks.insecure_s3', [
                'driver' => 's3',
                'endpoint' => 'http://insecure-minio.local:9000',
            ]);

            Http::fake(['https://alerts.example.test/dr' => Http::response(['ok' => true], 200)]);
            Log::shouldReceive('critical')->atLeast()->once();

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Insecure non-TLS endpoint rejected');

            app(SqliteBackupService::class)->createBackup($sourceDb, $backupDir, true, 'insecure_s3');
        } finally {
            Http::assertSent(fn ($request) => $request->url() === 'https://alerts.example.test/dr'
                && ($request['event'] ?? null) === 'sqlite_dr_alert');
            File::deleteDirectory($workDir);
        }
    }
}
