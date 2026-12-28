<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Throwable;

class SqliteBackupService
{
    private const STREAM_MAGIC = 'NPB1';

    private const CIPHER = 'aes-256-gcm';

    /**
     * Create a WAL-safe, integrity-verified, streaming-encrypted SQLite backup,
     * optionally replicate off-site, and prune expired artifacts.
     *
     * @return array<string, mixed>
     */
    public function createBackup(
        ?string $sourceDbPath = null,
        ?string $backupDir = null,
        bool $encrypt = true,
        ?string $replicaDisk = null
    ): array {
        $sourcePath = $sourceDbPath ?? config('database.connections.sqlite.database');
        $targetDir = $backupDir ?? config('agritech.backup.storage_path', storage_path('app/backups/sqlite'));

        try {
            if (! $sourcePath || ! is_file($sourcePath)) {
                throw new RuntimeException("Source SQLite database not found at '{$sourcePath}'.");
            }

            File::ensureDirectoryExists($targetDir);
            $this->assertDirectoryWritable($targetDir);

            $sourceBytes = (int) filesize($sourcePath)
                + (is_file($sourcePath.'-wal') ? (int) filesize($sourcePath.'-wal') : 0);
            $multiplier = (float) config('agritech.backup.min_free_space_multiplier', 2.5);
            $requiredBytes = (int) max($sourceBytes * $multiplier, 10 * 1024 * 1024);
            $this->assertSufficientDiskSpace($targetDir, $requiredBytes);

            $timestamp = now();
            $tier = $this->resolveRetentionTier($timestamp);
            $baseName = 'nxtperson-'.$timestamp->format('Ymd-His').'-'.Str::lower(Str::random(4)).'-'.$tier;
            $rawSnapshotPath = $targetDir.DIRECTORY_SEPARATOR.$baseName.'.sqlite';

            $pdo = new PDO('sqlite:'.$sourcePath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec('PRAGMA busy_timeout = 5000');
            $journalMode = strtolower((string) $pdo->query('PRAGMA journal_mode')->fetchColumn());
            $escapedPath = str_replace("'", "''", $rawSnapshotPath);
            $pdo->exec("VACUUM INTO '{$escapedPath}'");
            $pdo = null;

            $this->verifySqliteFile($rawSnapshotPath, 'Backup');

            $sha256 = hash_file('sha256', $rawSnapshotPath);
            $finalPath = $rawSnapshotPath;
            $encryptionFormat = 'none';
            $keyFingerprint = null;

            if ($encrypt) {
                $finalPath = $rawSnapshotPath.'.enc';
                try {
                    $keyFingerprint = $this->encryptFileStreaming($rawSnapshotPath, $finalPath);
                } catch (Throwable $encEx) {
                    @unlink($rawSnapshotPath);
                    @unlink($finalPath);
                    throw $encEx;
                }
                $encryptionFormat = 'stream_aes_256_gcm_v1';
                @unlink($rawSnapshotPath);
            }

            @chmod($finalPath, 0600);

            $manifestPath = $targetDir.DIRECTORY_SEPARATOR.$baseName.'.manifest.json';
            $manifest = [
                'tier' => $tier,
                'encrypted' => $encrypt,
                'encryption_format' => $encryptionFormat,
                'key_fingerprint' => $keyFingerprint,
                'wal_safe' => true,
                'journal_mode' => $journalMode,
                'sha256' => $sha256,
                'size_bytes' => (int) filesize($finalPath),
                'integrity_check' => 'ok',
                'foreign_key_violations' => 0,
                'created_at' => $timestamp->toIso8601String(),
                'backup_file' => basename($finalPath),
                'rpo_hours' => (int) config('agritech.backup.rpo_hours', 6),
                'rto_hours' => (int) config('agritech.backup.rto_hours', 4),
                'replicated_to' => null,
            ];

            $effectiveReplicaDisk = $replicaDisk ?? config('agritech.backup.replica_disk');
            if (is_string($effectiveReplicaDisk) && $effectiveReplicaDisk !== '') {
                $manifest['replicated_to'] = $this->replicateBackup($finalPath, $manifestPath, $manifest, $effectiveReplicaDisk);
            } else {
                file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            }

            @chmod($manifestPath, 0600);

            $pruned = $this->pruneExpiredBackups($targetDir);

            return [
                'status' => 'ok',
                'path' => $finalPath,
                'manifest_path' => $manifestPath,
                'manifest' => $manifest,
                'pruned' => $pruned,
            ];
        } catch (Throwable $e) {
            $this->alertPlatformAdmins('backup', $e);
            throw $e;
        }
    }

    /**
     * Restore a backup into a disposable staging file and verify checksum, integrity, and foreign keys.
     *
     * @return array<string, mixed>
     */
    public function restoreAndVerify(string $backupFilePath, ?string $targetRestoreDir = null, bool $encrypted = true): array
    {
        $startedAt = microtime(true);
        $restoreDir = $targetRestoreDir ?? storage_path('app/backups/restore_verify');
        $restoredPath = null;

        try {
            $restoredPath = $this->stageAndVerifyBackup($backupFilePath, $restoreDir, $encrypted);
            $restoredSha256 = hash_file('sha256', $restoredPath);

            @unlink($restoredPath);

            return [
                'status' => 'ok',
                'integrity_check' => 'ok',
                'foreign_key_violations' => 0,
                'sha256' => $restoredSha256,
                'duration_seconds' => round(microtime(true) - $startedAt, 4),
            ];
        } catch (Throwable $e) {
            if ($restoredPath && is_file($restoredPath)) {
                @unlink($restoredPath);
            }
            $this->alertPlatformAdmins('restore_verify', $e);
            throw $e;
        }
    }

    /**
     * Safely restore a verified backup onto a target SQLite database path with staging,
     * pre-restore rollback snapshot, WAL/SHM cleanup, and atomic replacement.
     *
     * @return array<string, mixed>
     */
    public function restoreToTarget(string $backupFilePath, string $targetDbPath, bool $encrypted = true): array
    {
        $startedAt = microtime(true);
        $targetDir = dirname($targetDbPath);
        $stagedPath = null;

        try {
            File::ensureDirectoryExists($targetDir);
            $this->assertDirectoryWritable($targetDir);

            $stagedPath = $this->stageAndVerifyBackup($backupFilePath, $targetDir, $encrypted);
            $restoredSha256 = hash_file('sha256', $stagedPath);
            @chmod($stagedPath, 0600);

            $rollbackBackupPath = null;
            if (is_file($targetDbPath)) {
                $rollbackBackupPath = $targetDbPath.'.pre-restore-'.now()->format('YmdHis').'.bak';
                try {
                    $rollbackPdo = new PDO('sqlite:'.$targetDbPath);
                    $rollbackPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    $rollbackPdo->exec('PRAGMA busy_timeout = 5000');
                    $escapedRollback = str_replace("'", "''", $rollbackBackupPath);
                    $rollbackPdo->exec("VACUUM INTO '{$escapedRollback}'");
                    $rollbackPdo = null;
                } catch (Throwable) {
                    $rollbackPdo = null;
                    @unlink($rollbackBackupPath);
                    if (! copy($targetDbPath, $rollbackBackupPath)) {
                        throw new RuntimeException("Failed to create pre-restore rollback copy at '{$rollbackBackupPath}'.");
                    }
                    if (is_file($targetDbPath.'-wal')) {
                        @copy($targetDbPath.'-wal', $rollbackBackupPath.'-wal');
                    }
                }
                @chmod($rollbackBackupPath, 0600);
            }

            $resolvedTarget = realpath($targetDbPath);
            $resolvedConfigured = realpath((string) config('database.connections.sqlite.database'));
            if (DB::getDriverName() === 'sqlite' && $resolvedTarget !== false && $resolvedTarget === $resolvedConfigured) {
                DB::disconnect('sqlite');
            }

            foreach ([$targetDbPath.'-wal', $targetDbPath.'-shm'] as $sidecar) {
                if (is_file($sidecar)) {
                    @unlink($sidecar);
                }
            }

            if (! @rename($stagedPath, $targetDbPath)) {
                if (! copy($stagedPath, $targetDbPath)) {
                    throw new RuntimeException("Failed to move staged restore file to '{$targetDbPath}'.");
                }
                @unlink($stagedPath);
            }
            $stagedPath = null;

            @chmod($targetDbPath, 0600);
            $this->verifySqliteFile($targetDbPath, 'Restored target', false);

            return [
                'status' => 'ok',
                'target_path' => $targetDbPath,
                'rollback_backup_path' => $rollbackBackupPath,
                'integrity_check' => 'ok',
                'foreign_key_violations' => 0,
                'sha256' => $restoredSha256,
                'duration_seconds' => round(microtime(true) - $startedAt, 4),
            ];
        } catch (Throwable $e) {
            if ($stagedPath && is_file($stagedPath)) {
                @unlink($stagedPath);
            }
            $this->alertPlatformAdmins('restore_target', $e);
            throw $e;
        }
    }

    /**
     * Check whether the latest backup satisfies the configured RPO window.
     *
     * @return array<string, mixed>
     */
    public function checkRpoStatus(?string $backupDir = null): array
    {
        $targetDir = $backupDir ?? config('agritech.backup.storage_path', storage_path('app/backups/sqlite'));
        $rpoHours = (int) config('agritech.backup.rpo_hours', 6);
        $manifests = is_dir($targetDir) ? (glob($targetDir.DIRECTORY_SEPARATOR.'*.manifest.json') ?: []) : [];
        rsort($manifests);

        if ($manifests === []) {
            $e = new RuntimeException("No SQLite backup manifests found in '{$targetDir}' (RPO={$rpoHours}h).");
            $this->alertPlatformAdmins('rpo_breach', $e);

            return [
                'status' => 'breach',
                'reason' => 'no_backups_found',
                'rpo_hours' => $rpoHours,
                'age_hours' => null,
                'latest_manifest' => null,
            ];
        }

        $latestManifestPath = $manifests[0];
        $data = json_decode((string) file_get_contents($latestManifestPath), true);
        if (! is_array($data) || empty($data['created_at'])) {
            $e = new RuntimeException("Latest backup manifest '{$latestManifestPath}' is invalid.");
            $this->alertPlatformAdmins('rpo_breach', $e);

            return [
                'status' => 'breach',
                'reason' => 'invalid_manifest',
                'rpo_hours' => $rpoHours,
                'age_hours' => null,
                'latest_manifest' => $latestManifestPath,
            ];
        }

        $createdAt = Carbon::parse($data['created_at']);
        $ageHours = round($createdAt->diffInMinutes(now()) / 60, 2);
        $backupFile = $targetDir.DIRECTORY_SEPARATOR.($data['backup_file'] ?? '');

        if (! is_file($backupFile)) {
            $e = new RuntimeException("Latest backup artifact '{$backupFile}' is missing.");
            $this->alertPlatformAdmins('rpo_breach', $e);

            return [
                'status' => 'breach',
                'reason' => 'missing_backup_file',
                'rpo_hours' => $rpoHours,
                'age_hours' => $ageHours,
                'latest_manifest' => $latestManifestPath,
            ];
        }

        if ($ageHours > $rpoHours) {
            $e = new RuntimeException("SQLite backup RPO breached: latest backup is {$ageHours}h old (limit {$rpoHours}h).");
            $this->alertPlatformAdmins('rpo_breach', $e);

            return [
                'status' => 'breach',
                'reason' => 'rpo_exceeded',
                'rpo_hours' => $rpoHours,
                'age_hours' => $ageHours,
                'latest_manifest' => $latestManifestPath,
            ];
        }

        return [
            'status' => 'ok',
            'reason' => null,
            'rpo_hours' => $rpoHours,
            'age_hours' => $ageHours,
            'latest_manifest' => $latestManifestPath,
        ];
    }

    public function pruneExpiredBackups(string $targetDir): int
    {
        if (! is_dir($targetDir)) {
            return 0;
        }

        $dailyCutoff = now()->subDays((int) config('agritech.backup.daily_retention_days', 30));
        $monthlyCutoff = now()->subMonths((int) config('agritech.backup.monthly_retention_months', 12));
        $sixHourlyCutoff = now()->subDays(7);
        $pruned = 0;

        foreach (glob($targetDir.DIRECTORY_SEPARATOR.'*.manifest.json') ?: [] as $manifestFile) {
            $data = json_decode((string) file_get_contents($manifestFile), true);
            if (! is_array($data) || empty($data['created_at']) || empty($data['tier'])) {
                continue;
            }

            $createdAt = Carbon::parse($data['created_at']);
            $expired = match ($data['tier']) {
                'monthly' => $createdAt->lt($monthlyCutoff),
                'daily' => $createdAt->lt($dailyCutoff),
                default => $createdAt->lt($sixHourlyCutoff),
            };

            if ($expired) {
                $backupFile = $targetDir.DIRECTORY_SEPARATOR.($data['backup_file'] ?? '');
                if (is_file($backupFile)) {
                    @unlink($backupFile);
                }
                @unlink($manifestFile);
                $pruned++;
            }
        }

        return $pruned;
    }

    /**
     * Replicate encrypted backup and manifest to configured off-site storage disk.
     *
     * @param  array<string, mixed>  $manifest
     * @return array<string, mixed>
     */
    protected function replicateBackup(string $backupFilePath, string $manifestPath, array $manifest, string $diskName): array
    {
        $diskConfig = config("filesystems.disks.{$diskName}");
        if (! is_array($diskConfig)) {
            throw new RuntimeException("Backup replica disk '{$diskName}' is not configured.");
        }

        if ((bool) config('agritech.backup.require_tls_in_transit', true)) {
            $endpoint = (string) ($diskConfig['endpoint'] ?? $diskConfig['url'] ?? '');
            if ($endpoint !== '' && str_starts_with(strtolower($endpoint), 'http://')) {
                throw new RuntimeException("Insecure non-TLS endpoint rejected for backup replica disk '{$diskName}'.");
            }
        }

        $prefix = trim((string) config('agritech.backup.replica_prefix', 'sqlite-backups'), '/');
        $disk = Storage::disk($diskName);

        $replicatedBackup = $disk->putFileAs($prefix, new \Illuminate\Http\File($backupFilePath), basename($backupFilePath));
        if ($replicatedBackup === false) {
            throw new RuntimeException("Failed to replicate backup file to disk '{$diskName}'.");
        }

        $manifest['replicated_to'] = [
            'disk' => $diskName,
            'path' => $replicatedBackup,
            'replicated_at' => now()->toIso8601String(),
        ];
        file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $replicatedManifest = $disk->putFileAs($prefix, new \Illuminate\Http\File($manifestPath), basename($manifestPath));
        if ($replicatedManifest === false) {
            throw new RuntimeException("Failed to replicate backup manifest to disk '{$diskName}'.");
        }

        return $manifest['replicated_to'];
    }

    protected function stageAndVerifyBackup(string $backupFilePath, string $stagingDir, bool $encrypted): string
    {
        if (! is_file($backupFilePath)) {
            throw new RuntimeException("Backup file not found at '{$backupFilePath}'.");
        }

        File::ensureDirectoryExists($stagingDir);
        $this->assertDirectoryWritable($stagingDir);

        $requiredBytes = (int) max((int) filesize($backupFilePath) * 2, 10 * 1024 * 1024);
        $this->assertSufficientDiskSpace($stagingDir, $requiredBytes);

        $stagedPath = $stagingDir.DIRECTORY_SEPARATOR.'.restore-staging-'.uniqid().'.sqlite';

        if ($encrypted) {
            $this->decryptBackupFile($backupFilePath, $stagedPath);
        } else {
            if (! copy($backupFilePath, $stagedPath)) {
                throw new RuntimeException("Failed to stage plaintext backup from '{$backupFilePath}'.");
            }
        }

        $restoredSha256 = hash_file('sha256', $stagedPath);
        $manifestPath = preg_replace('/\.sqlite(\.enc)?$/', '.manifest.json', $backupFilePath);
        if ($manifestPath && is_file($manifestPath)) {
            $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
            if (isset($manifest['sha256']) && ! hash_equals((string) $manifest['sha256'], (string) $restoredSha256)) {
                @unlink($stagedPath);
                throw new RuntimeException('Backup SHA-256 mismatch during restore verification.');
            }
        }

        $this->verifySqliteFile($stagedPath, 'Restore');

        return $stagedPath;
    }

    protected function verifySqliteFile(string $sqlitePath, string $label, bool $unlinkOnFailure = true): void
    {
        $pdo = new PDO('sqlite:'.$sqlitePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $integrity = (string) $pdo->query('PRAGMA integrity_check')->fetchColumn();
        $fkViolations = $pdo->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
        $pdo = null;

        if ($integrity !== 'ok' || count($fkViolations) > 0) {
            if ($unlinkOnFailure) {
                @unlink($sqlitePath);
            }
            throw new RuntimeException("{$label} integrity check failed (integrity={$integrity}, fk=".count($fkViolations).').');
        }
    }

    protected function encryptFileStreaming(string $sourcePath, string $destPath): string
    {
        $keys = $this->resolveEncryptionKeys();
        $primaryKey = $keys[0];
        $chunkSize = max(65536, (int) config('agritech.backup.chunk_size_bytes', 1048576));

        $in = fopen($sourcePath, 'rb');
        $out = fopen($destPath, 'wb');
        if ($in === false || $out === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                fclose($out);
            }
            throw new RuntimeException('Unable to open file streams for backup encryption.');
        }

        try {
            fwrite($out, self::STREAM_MAGIC);
            while (! feof($in)) {
                $chunk = fread($in, $chunkSize);
                if ($chunk === false) {
                    throw new RuntimeException('Failed reading SQLite snapshot stream.');
                }
                if ($chunk === '') {
                    break;
                }
                $iv = random_bytes(12);
                $tag = '';
                $cipherChunk = openssl_encrypt($chunk, self::CIPHER, $primaryKey, OPENSSL_RAW_DATA, $iv, $tag);
                if ($cipherChunk === false || strlen($tag) !== 16) {
                    throw new RuntimeException('Streaming AES-256-GCM encryption failed.');
                }
                fwrite($out, $iv.$tag.pack('N', strlen($cipherChunk)).$cipherChunk);
            }
        } finally {
            fclose($in);
            fclose($out);
        }

        return substr(hash('sha256', $primaryKey), 0, 12);
    }

    protected function decryptBackupFile(string $sourcePath, string $destPath): void
    {
        $keys = $this->resolveEncryptionKeys();
        $in = fopen($sourcePath, 'rb');
        if ($in === false) {
            throw new RuntimeException("Unable to open encrypted backup '{$sourcePath}'.");
        }

        $magic = fread($in, 4);
        fclose($in);

        if ($magic === self::STREAM_MAGIC) {
            $lastError = null;
            foreach ($keys as $candidateKey) {
                try {
                    $this->decryptFileStreamingWithKey($sourcePath, $destPath, $candidateKey);

                    return;
                } catch (Throwable $e) {
                    $lastError = $e;
                    if (is_file($destPath)) {
                        @unlink($destPath);
                    }
                }
            }

            throw new RuntimeException('Failed to decrypt streaming backup with active or previous APP_KEYs: '.($lastError?->getMessage() ?? 'unknown error'));
        }

        // Backward compatibility for legacy Crypt::encryptString(base64_encode(...)) backups
        $ciphertext = (string) file_get_contents($sourcePath);
        $decoded = base64_decode(Crypt::decryptString($ciphertext), true);
        if ($decoded === false) {
            throw new RuntimeException('Failed to decode legacy decrypted SQLite payload.');
        }
        file_put_contents($destPath, $decoded);
    }

    protected function decryptFileStreamingWithKey(string $sourcePath, string $destPath, string $key): void
    {
        $in = fopen($sourcePath, 'rb');
        $out = fopen($destPath, 'wb');
        if ($in === false || $out === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                fclose($out);
            }
            throw new RuntimeException('Unable to open streams for backup decryption.');
        }

        try {
            $magic = fread($in, 4);
            if ($magic !== self::STREAM_MAGIC) {
                throw new RuntimeException('Invalid streaming backup header.');
            }

            while (! feof($in)) {
                $header = fread($in, 32);
                if ($header === false || $header === '') {
                    break;
                }
                if (strlen($header) < 32) {
                    throw new RuntimeException('Truncated encrypted backup chunk header.');
                }

                $iv = substr($header, 0, 12);
                $tag = substr($header, 12, 16);
                $lenData = unpack('Nlen', substr($header, 28, 4));
                $cipherLen = (int) ($lenData['len'] ?? 0);
                if ($cipherLen <= 0) {
                    throw new RuntimeException('Invalid encrypted backup chunk length.');
                }

                $cipherChunk = '';
                $remaining = $cipherLen;
                while ($remaining > 0 && ! feof($in)) {
                    $part = fread($in, $remaining);
                    if ($part === false || $part === '') {
                        break;
                    }
                    $cipherChunk .= $part;
                    $remaining -= strlen($part);
                }

                if (strlen($cipherChunk) !== $cipherLen) {
                    throw new RuntimeException('Truncated encrypted backup chunk payload.');
                }

                $plain = openssl_decrypt($cipherChunk, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
                if ($plain === false) {
                    throw new RuntimeException('GCM authentication tag mismatch.');
                }

                fwrite($out, $plain);
            }
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function resolveEncryptionKeys(): array
    {
        $rawKeys = array_filter([
            config('app.key'),
            ...(array) config('app.previous_keys', []),
        ], fn ($k): bool => is_string($k) && $k !== '');

        if ($rawKeys === []) {
            throw new RuntimeException('APP_KEY must be configured for encrypted SQLite backups.');
        }

        $resolved = [];
        foreach ($rawKeys as $rawKey) {
            if (str_starts_with($rawKey, 'base64:')) {
                $decoded = base64_decode(substr($rawKey, 7), true);
                if ($decoded !== false && $decoded !== '') {
                    $resolved[] = hash('sha256', $decoded, true);

                    continue;
                }
            }
            $resolved[] = hash('sha256', $rawKey, true);
        }

        return $resolved;
    }

    protected function assertDirectoryWritable(string $dir): void
    {
        if (! is_dir($dir)) {
            throw new RuntimeException("Backup/restore directory '{$dir}' does not exist.");
        }

        $probe = $dir.DIRECTORY_SEPARATOR.'.write-probe-'.uniqid('', true);
        $written = @file_put_contents($probe, '');
        if ($written === false) {
            throw new RuntimeException("Backup/restore directory '{$dir}' is not writable.");
        }
        @unlink($probe);
    }

    protected function assertSufficientDiskSpace(string $dir, int $requiredBytes): void
    {
        $free = @disk_free_space($dir);
        if ($free !== false && $free < $requiredBytes) {
            throw new RuntimeException("Insufficient disk space in '{$dir}': required {$requiredBytes} bytes, available {$free} bytes.");
        }
    }

    protected function resolveRetentionTier(Carbon $timestamp): string
    {
        if ($timestamp->day === 1 && $timestamp->hour < 6) {
            return 'monthly';
        }

        if ($timestamp->hour < 6) {
            return 'daily';
        }

        return 'six_hourly';
    }

    protected function alertPlatformAdmins(string $operation, Throwable $e): void
    {
        $message = "SQLite DR {$operation} failed: {$e->getMessage()}";

        try {
            Log::critical("SQLite DR {$operation} failed", [
                'operation' => $operation,
                'error' => $e->getMessage(),
            ]);
        } catch (Throwable) {
            error_log($message);
        }

        // DB-independent external alerts (work even when SQLite is corrupt or locked)
        $alertEmail = config('agritech.backup.alert_email');
        if (is_string($alertEmail) && $alertEmail !== '') {
            try {
                Mail::raw($message, function ($mail) use ($alertEmail, $operation): void {
                    $mail->to($alertEmail)->subject("[CRITICAL] NxtPerson SQLite DR Alert: {$operation}");
                });
            } catch (Throwable) {
                // Never mask original DR exception
            }
        }

        $webhookUrl = config('agritech.backup.alert_webhook_url');
        if (is_string($webhookUrl) && $webhookUrl !== '') {
            try {
                $requireTls = (bool) config('agritech.backup.require_tls_in_transit', true);
                if (! $requireTls || str_starts_with(strtolower($webhookUrl), 'https://')) {
                    Http::timeout(5)->post($webhookUrl, [
                        'event' => 'sqlite_dr_alert',
                        'operation' => $operation,
                        'message' => $message,
                        'timestamp' => now()->toIso8601String(),
                    ]);
                }
            } catch (Throwable) {
                // Never mask original DR exception
            }
        }

        // Best-effort database notification (skipped cleanly if DB is unavailable)
        try {
            $admins = User::where('role', 'admin')->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new class($operation, $e->getMessage()) extends BaseNotification
                {
                    public function __construct(public string $operation, public string $error) {}

                    /**
                     * @return array<int, string>
                     */
                    public function via(object $notifiable): array
                    {
                        return ['database'];
                    }

                    /**
                     * @return array<string, mixed>
                     */
                    public function toArray(object $notifiable): array
                    {
                        return [
                            'type' => 'dr_backup_failure',
                            'operation' => $this->operation,
                            'message' => "SQLite {$this->operation} failed: {$this->error}",
                        ];
                    }
                });
            }
        } catch (Throwable) {
            // DB-independent log/mail/webhook already emitted; never mask original exception.
        }
    }
}
