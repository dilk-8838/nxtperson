<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class TaskK16BMultiProcessConcurrencyTest extends TestCase
{
    public function test_multi_process_sqlite_concurrency_under_wal_and_delete(): void
    {
        foreach (['WAL', 'DELETE'] as $mode) {
            $tmpDb = tempnam(sys_get_temp_dir(), 'nxt_k16b_mp_'.$mode.'_');
            $this->assertNotFalse($tmpDb);
            $workerScript = tempnam(sys_get_temp_dir(), 'nxt_k16b_wk_');
            $this->assertNotFalse($workerScript);

            try {
                $pdo = new \PDO('sqlite:'.$tmpDb);
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                $pdo->exec('PRAGMA foreign_keys = ON');
                $pdo->exec("PRAGMA journal_mode = {$mode}");
                $pdo->exec('PRAGMA busy_timeout = 5000');

                // Apply minimal exact schema from K16 recovery unique partial index + append-only audit
                $pdo->exec("
                    CREATE TABLE org_recovery (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        organization_type TEXT NOT NULL,
                        organization_id INTEGER NOT NULL,
                        requester_email TEXT NOT NULL,
                        status TEXT NOT NULL
                    );
                    CREATE UNIQUE INDEX uq_org_recovery_pending_target_email
                    ON org_recovery (organization_type, organization_id, LOWER(TRIM(requester_email)))
                    WHERE status = 'pending';
                ");
                $pdo = null;

                // Worker script races to insert duplicate mixed-case pending recovery request
                $code = <<<'PHP'
<?php
$db = $argv[1];
$email = $argv[2];
$pdo = new PDO('sqlite:' . $db);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA busy_timeout = 5000');
usleep(random_int(5000, 15000));
try {
    $pdo->exec('BEGIN IMMEDIATE');
    $stmt = $pdo->prepare("INSERT INTO org_recovery (organization_type, organization_id, requester_email, status) VALUES ('buyer', 1, ?, 'pending')");
    $stmt->execute([$email]);
    $pdo->exec('COMMIT');
    echo "OK\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->exec('ROLLBACK'); }
    echo "CONFLICT\n";
}
PHP;
                file_put_contents($workerScript, $code);

                $emails = ['owner@test.local', 'OWNER@Test.Local', '  owner@TEST.local  ', 'Owner@test.local'];
                $procs = [];
                $pipes = [];
                foreach ($emails as $i => $em) {
                    $cmd = [PHP_BINARY, $workerScript, $tmpDb, $em];
                    $desc = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                    $proc = proc_open($cmd, $desc, $p);
                    $this->assertIsResource($proc);
                    $procs[$i] = $proc;
                    $pipes[$i] = $p;
                }

                $ok = 0;
                $conflict = 0;
                foreach ($procs as $i => $proc) {
                    $out = trim((string) stream_get_contents($pipes[$i][1]));
                    fclose($pipes[$i][1]);
                    fclose($pipes[$i][2]);
                    proc_close($proc);
                    if ($out === 'OK') {
                        $ok++;
                    } else {
                        $conflict++;
                    }
                }

                $this->assertSame(1, $ok, "Exactly 1 worker must win under {$mode} mode.");
                $this->assertSame(3, $conflict, "3 conflicting workers must fail cleanly under {$mode} mode.");

                $check = new \PDO('sqlite:'.$tmpDb);
                $this->assertSame(1, (int) $check->query('SELECT COUNT(*) FROM org_recovery')->fetchColumn());
                $this->assertSame('ok', $check->query('PRAGMA integrity_check')->fetchColumn());
                $this->assertSame(0, count($check->query('PRAGMA foreign_key_check')->fetchAll()));
                $check = null;
            } finally {
                @unlink($workerScript);
                foreach (['', '-wal', '-shm', '-journal'] as $suffix) {
                    if (file_exists($tmpDb.$suffix)) {
                        @unlink($tmpDb.$suffix);
                    }
                }
            }
        }
    }
}
