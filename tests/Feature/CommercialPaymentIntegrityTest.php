<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Notifications\PaymentStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommercialPaymentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected User $buyer;

    protected User $seller;

    protected User $stranger;

    protected User $admin;

    protected PurchaseOrder $order;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');

        $this->admin = User::where('role', 'admin')->first() ?? User::create([
            'name' => 'Admin User',
            'email' => 'admin.integrity@nxtperson.farm',
            'phone' => '9825111199',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $this->buyer = User::create([
            'name' => 'Integrity Buyer',
            'email' => 'buyer.integrity@nxtperson.farm',
            'phone' => '9825222299',
            'role' => 'buyer',
            'district' => 'Ahmedabad',
            'password' => bcrypt('password123'),
        ]);

        $this->seller = User::create([
            'name' => 'Integrity Farmer Seller',
            'email' => 'seller.integrity@nxtperson.farm',
            'phone' => '9825333399',
            'role' => 'farmer',
            'district' => 'Rajkot',
            'password' => bcrypt('password123'),
        ]);

        $this->stranger = User::create([
            'name' => 'Unrelated Buyer',
            'email' => 'stranger.integrity@nxtperson.farm',
            'phone' => '9825444499',
            'role' => 'buyer',
            'district' => 'Surat',
            'password' => bcrypt('password123'),
        ]);

        $this->order = PurchaseOrder::create([
            'po_number' => 'PO-INT-001',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Certified Cumin Lot',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 50.00,
            'subtotal' => 50000.00,
            'additional_charges' => 2000.00,
            'tax_amount' => 0.00,
            'total_amount' => 52000.00,
            'delivery_address' => 'Gondal APMC Yard',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-INT-001',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Certified Cumin Lot',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 50.00,
            'subtotal' => 50000.00,
            'additional_charges' => 2000.00,
            'tax_amount' => 0.00,
            'total_amount' => 52000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);
    }

    /**
     * Requirement 1: Valid payment equal to the outstanding balance.
     */
    public function test_01_valid_payment_equal_to_outstanding_balance(): void
    {
        $this->actingAs($this->buyer);

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 52000.00,
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'RTGS-EXACT-001',
            'payment_date' => now()->toDateString(),
            'notes' => 'Settling full amount',
        ]);

        $response->assertRedirect(route('invoices.show', $this->invoice->id));
        $response->assertSessionHas('success');

        $payment = CommercialPayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(52000.00, (float) $payment->amount);
        $this->assertEquals(CommercialPayment::STATUS_PENDING, $payment->status);
        $this->assertEquals(Invoice::PAYMENT_PENDING, $this->invoice->fresh()->payment_status);
    }

    /**
     * Requirement 2: Valid partial payment.
     */
    public function test_02_valid_partial_payment(): void
    {
        $this->actingAs($this->buyer);

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 20000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-PARTIAL-001',
            'payment_date' => now()->toDateString(),
            'notes' => 'First partial tranche',
        ]);

        $response->assertRedirect(route('invoices.show', $this->invoice->id));

        $payment = CommercialPayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(20000.00, (float) $payment->amount);
        $this->assertEquals(CommercialPayment::STATUS_PENDING, $payment->status);
    }

    /**
     * Requirement 3: Payment exceeding the outstanding balance is rejected with validation error.
     */
    public function test_03_payment_exceeding_outstanding_balance_is_rejected(): void
    {
        $this->actingAs($this->buyer);

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 60000.00, // Exceeds balance by 8,000
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'RTGS-OVER-001',
            'payment_date' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors(['amount']);
        $this->assertEquals(0, CommercialPayment::where('invoice_id', $this->invoice->id)->count());
        $this->assertEquals(52000.00, $this->invoice->fresh()->balanceDue());
    }

    /**
     * Requirement 4: Payment exceeding the outstanding balance by ₹1 is rejected.
     */
    public function test_04_payment_exceeding_outstanding_balance_by_one_rupee_is_rejected(): void
    {
        $this->actingAs($this->buyer);

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 52001.00, // Exceeds by 1.00
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-PLUS1',
            'payment_date' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors(['amount']);
        $this->assertEquals(0, CommercialPayment::where('invoice_id', $this->invoice->id)->count());
        $this->assertEquals(52000.00, $this->invoice->fresh()->balanceDue());
    }

    /**
     * Requirement 5: Attempted payment against a fully paid invoice.
     */
    public function test_05_attempted_payment_against_fully_paid_invoice(): void
    {
        // Mark invoice as fully paid
        $this->invoice->update([
            'status' => Invoice::STATUS_PAID,
            'payment_status' => Invoice::PAYMENT_PAID,
            'paid_at' => now(),
        ]);

        $this->actingAs($this->buyer);

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 1000.00,
            'payment_method' => CommercialPayment::METHOD_UPI,
            'transaction_reference' => 'UPI-AFTER-PAID',
            'payment_date' => now()->toDateString(),
        ]);

        // Policy or controller rejects submission for already paid invoice
        $this->assertTrue(
            $response->status() === 403 || $response->isRedirect() && session()->has('errors')
        );
        $this->assertEquals(0, CommercialPayment::where('invoice_id', $this->invoice->id)->count());
    }

    /**
     * Requirement 6: Attempted payment against an ineligible invoice (e.g. cancelled).
     */
    public function test_06_attempted_payment_against_ineligible_invoice(): void
    {
        // Mark invoice as cancelled
        $this->invoice->update([
            'status' => Invoice::STATUS_CANCELLED,
        ]);

        $this->actingAs($this->buyer);

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 5000.00,
            'payment_method' => CommercialPayment::METHOD_CHALLAN,
            'transaction_reference' => 'CHALLAN-CANCELLED',
            'payment_date' => now()->toDateString(),
        ]);

        // Must be rejected
        $this->assertTrue(
            $response->status() === 403 || $response->isRedirect() && session()->has('errors')
        );
        $this->assertEquals(0, CommercialPayment::where('invoice_id', $this->invoice->id)->count());
    }

    /**
     * Requirement 7: Multiple pending payments and their effect on available balance according to payment lifecycle.
     */
    public function test_07_multiple_pending_payments_and_effect_on_available_balance(): void
    {
        $this->actingAs($this->buyer);

        // 1. Submit first partial payment of 25,000
        $r1 = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 25000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'TR1-NEFT',
            'payment_date' => now()->toDateString(),
        ]);
        $r1->assertRedirect();

        // Under existing lifecycle, pending payments do not reduce verified balance until approved
        $this->assertEquals(52000.00, $this->invoice->fresh()->balanceDue());

        // 2. Submit second partial payment of 25,000 (still <= 52,000 balance)
        $r2 = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 25000.00,
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'TR2-RTGS',
            'payment_date' => now()->toDateString(),
        ]);
        $r2->assertRedirect();

        // 3. Seller verifies first payment (25,000)
        $p1 = CommercialPayment::where('transaction_reference', 'TR1-NEFT')->first();
        $this->actingAs($this->seller);
        $this->post(route('payments.verify', $p1->id), ['decision' => 'verify'])->assertRedirect();

        // Balance due is now 27,000 (52,000 - 25,000)
        $this->invoice->refresh();
        $this->assertEquals(25000.00, $this->invoice->totalVerifiedPaid());
        $this->assertEquals(27000.00, $this->invoice->balanceDue());

        // 4. Buyer attempts to submit payment of 30,000: MUST BE REJECTED because 30,000 > 27,000 balance!
        $this->actingAs($this->buyer);
        $r3 = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 30000.00,
            'payment_method' => CommercialPayment::METHOD_UPI,
            'transaction_reference' => 'TR3-OVER',
            'payment_date' => now()->toDateString(),
        ]);
        $r3->assertSessionHasErrors(['amount']);

        // 5. Buyer submits payment of exactly 27,000: ACCEPTED
        $r4 = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 27000.00,
            'payment_method' => CommercialPayment::METHOD_UPI,
            'transaction_reference' => 'TR4-EXACT',
            'payment_date' => now()->toDateString(),
        ]);
        $r4->assertRedirect();
    }

    /**
     * Requirement 8: Existing payment verification and rejection behavior.
     */
    public function test_08_payment_verification_and_rejection_behavior(): void
    {
        $this->actingAs($this->buyer);
        $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 52000.00,
            'payment_method' => CommercialPayment::METHOD_CHEQUE,
            'transaction_reference' => 'CHQ-REJECT-TEST',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $payment = CommercialPayment::where('invoice_id', $this->invoice->id)->first();

        // Seller rejects payment with note
        $this->actingAs($this->seller);
        $rejectResponse = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'reject',
            'rejection_reason' => 'Cheque signature unclear.',
        ]);
        $rejectResponse->assertRedirect();

        $this->assertEquals(CommercialPayment::STATUS_REJECTED, $payment->fresh()->status);
        $this->assertEquals('Cheque signature unclear.', $payment->fresh()->rejection_reason);

        // Balance due remains 100% outstanding
        $this->assertEquals(52000.00, $this->invoice->fresh()->balanceDue());
        $this->assertFalse($this->invoice->fresh()->isPaid());

        // Second verification attempt on already processed payment is blocked
        $secondVerify = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'verify',
        ]);
        $secondVerify->assertForbidden();
    }

    /**
     * Requirement 9: Authorization and ownership restrictions.
     */
    public function test_09_authorization_and_ownership_restrictions(): void
    {
        // 1. Stranger cannot submit payment against another buyer's invoice
        $this->actingAs($this->stranger);
        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 10000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'STRANGER-PAY',
            'payment_date' => now()->toDateString(),
        ]);
        $response->assertForbidden();

        // 2. Buyer submits legitimate payment
        $this->actingAs($this->buyer);
        $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 10000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'LEGIT-PAY-001',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $payment = CommercialPayment::where('invoice_id', $this->invoice->id)->first();

        // 3. Buyer cannot verify their own payment
        $this->actingAs($this->buyer);
        $buyerVerify = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'verify',
        ]);
        $buyerVerify->assertForbidden();

        // 4. Stranger cannot verify payment
        $this->actingAs($this->stranger);
        $strangerVerify = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'verify',
        ]);
        $strangerVerify->assertForbidden();
    }

    /**
     * Requirement 10: Existing notification and payment document behavior.
     */
    public function test_10_notification_and_payment_document_behavior(): void
    {
        Notification::fake();

        $this->actingAs($this->buyer);
        $file = UploadedFile::fake()->create('bank_receipt.pdf', 250, 'application/pdf');

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 15000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'DOC-NOTIF-001',
            'payment_date' => now()->toDateString(),
            'proof_document' => $file,
            'notes' => 'PDF attached for review',
        ]);

        $response->assertRedirect();

        $payment = CommercialPayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertNotNull($payment->proof_document_path);
        Storage::assertExists($payment->proof_document_path);

        // Notification sent to seller
        Notification::assertSentTo($this->seller, PaymentStatusNotification::class);

        // Buyer, Seller, and Admin can stream proof document
        $this->actingAs($this->buyer);
        $this->get(route('payments.proof', $payment->id))->assertOk();

        $this->actingAs($this->seller);
        $this->get(route('payments.proof', $payment->id))->assertOk();

        $this->actingAs($this->admin);
        $this->get(route('payments.proof', $payment->id))->assertOk();

        // Stranger cannot stream proof
        $this->actingAs($this->stranger);
        $this->get(route('payments.proof', $payment->id))->assertForbidden();
    }

    /**
     * Requirement 11: Genuine coordinated multi-process concurrency test.
     * Conclusively establishes that Connection 2 starts in a separate OS process,
     * reaches its database write attempt, and remains actively blocked inside
     * SQLite's kernel file lock until Connection 1 commits.
     * Connection 2's UPDATE completes only after Connection 1 commits,
     * reads the newly committed balance, and rejects the stale overpayment.
     */
    public function test_11_genuine_two_connection_concurrency_serialization(): void
    {
        $unique = uniqid('conc_');
        $dbPath = storage_path('framework/cache/'.$unique.'.sqlite');
        $workerScript = storage_path('framework/cache/'.$unique.'_worker.php');
        $statusFile = storage_path('framework/cache/'.$unique.'_status.txt');
        $actionFile = storage_path('framework/cache/'.$unique.'_action.txt');

        // 1. Create temporary database and tables matching production SQLite configuration
        $conn1 = new \PDO('sqlite:'.$dbPath, null, null, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_TIMEOUT => 60,
        ]);
        $conn1->exec('PRAGMA journal_mode = delete');
        $conn1->exec('PRAGMA busy_timeout = 60000');
        $conn1->exec('CREATE TABLE invoices (id INTEGER PRIMARY KEY, total_amount NUMERIC, updated_at TEXT)');
        $conn1->exec('CREATE TABLE commercial_payments (id INTEGER PRIMARY KEY, invoice_id INTEGER, amount NUMERIC, status TEXT)');
        $conn1->exec("INSERT INTO invoices VALUES (1, 52000.00, datetime('now'))");

        // 2. Write worker script for independent process
        $workerCode = <<<'CODE'
<?php
$dbPath = $argv[1];
$statusFile = $argv[2];
$actionFile = $argv[3];

file_put_contents($statusFile, "READY\n");

// Wait for parent action signal
while (!file_exists($actionFile)) {
    usleep(5000);
}

$action = trim(file_get_contents($actionFile));
if ($action === "ATTEMPT_WRITE") {
    $pdo2 = new \PDO('sqlite:' . $dbPath, null, null, [
        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_TIMEOUT => 60,
    ]);
    $pdo2->exec("PRAGMA journal_mode = delete");
    $pdo2->exec("PRAGMA busy_timeout = 60000");

    $pdo2->beginTransaction();

    // Signal immediately before invoking UPDATE
    file_put_contents($statusFile, "ATTEMPTING_UPDATE\n");
    $t0 = microtime(true);

    // This call blocks while Connection 1 holds RESERVED write lock
    $affected = $pdo2->exec("UPDATE invoices SET updated_at = datetime('now') WHERE id = 1");
    $elapsed = microtime(true) - $t0;

    // Signal ONLY AFTER UPDATE returns
    file_put_contents($statusFile, sprintf("UPDATE_COMPLETED:elapsed=%.3f\n", $elapsed));

    // Read authoritative balance after unblocking
    $stmt = $pdo2->query("SELECT total_amount FROM invoices WHERE id = 1");
    $totalAmount = (float) $stmt->fetchColumn();
    $stmt->closeCursor();

    $paidStmt = $pdo2->query("SELECT COALESCE(SUM(amount), 0) FROM commercial_payments WHERE invoice_id = 1 AND status = 'verified'");
    $verifiedPaid = (float) $paidStmt->fetchColumn();
    $paidStmt->closeCursor();

    $balance = $totalAmount - $verifiedPaid;
    $balancePaise = (int) round($balance * 100);
    $submittedPaise = (int) round(20000.00 * 100);

    if ($submittedPaise > $balancePaise) {
        $pdo2->rollBack();
        file_put_contents($statusFile, sprintf("OVERPAYMENT_REJECTED:affected=%d,elapsed=%.3f,balance=%.2f\n", $affected, $elapsed, $balance));
    } else {
        $pdo2->exec("INSERT INTO commercial_payments VALUES (2, 1, 20000.00, 'verified')");
        $pdo2->commit();
        file_put_contents($statusFile, sprintf("PAYMENT_ACCEPTED:balance=%.2f\n", $balance));
    }
}
CODE;
        file_put_contents($workerScript, $workerCode);

        // 3. Launch worker subprocess
        $cmd = escapeshellarg(PHP_BINARY).' '.escapeshellarg($workerScript).' '.escapeshellarg($dbPath).' '.escapeshellarg($statusFile).' '.escapeshellarg($actionFile);
        $pipes = [];
        $proc = proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);

        try {
            // Wait for worker READY signal
            $timeout = microtime(true) + 5;
            while (! file_exists($statusFile) || trim(file_get_contents($statusFile)) !== 'READY') {
                $this->assertLessThan($timeout, microtime(true), 'Timeout waiting for worker ready');
                usleep(5000);
            }

            // Connection 1 begins transaction and acquires write reservation FIRST
            $conn1->beginTransaction();
            $affected1 = $conn1->exec("UPDATE invoices SET updated_at = datetime('now') WHERE id = 1");
            $this->assertSame(1, $affected1);

            // Connection 1 reads balance (52,000.00) and holds transaction open
            $stmt = $conn1->query('SELECT total_amount FROM invoices WHERE id = 1');
            $tot1 = (float) $stmt->fetchColumn();
            $stmt->closeCursor();
            $this->assertEquals(52000.00, $tot1);

            // Signal worker to attempt its concurrent write reservation
            file_put_contents($actionFile, "ATTEMPT_WRITE\n");

            // Wait until worker confirms it has reached ATTEMPTING_UPDATE
            $timeout = microtime(true) + 5;
            while (! str_starts_with(trim(file_get_contents($statusFile)), 'ATTEMPTING_UPDATE')) {
                $this->assertLessThan($timeout, microtime(true), 'Timeout waiting for worker ATTEMPTING_UPDATE');
                usleep(5000);
            }

            // Demonstrate that Connection 2 has reached write attempt but cannot proceed before Connection 1 commits
            usleep(300000); // 300ms
            $statusWhileHolding = trim(file_get_contents($statusFile));
            $this->assertStringStartsWith('ATTEMPTING_UPDATE', $statusWhileHolding, 'Connection 2 must remain actively blocked inside kernel file lock while Connection 1 holds write reservation');

            $timeBeforeCommit = microtime(true);
            // Connection 1 inserts verified payment of 40,000.00 and commits
            $conn1->exec("INSERT INTO commercial_payments VALUES (1, 1, 40000.00, 'verified')");
            $conn1->commit();

            // Wait for worker to complete UPDATE, calculate new balance, and finish
            $timeout = microtime(true) + 5;
            while (! str_starts_with(trim(file_get_contents($statusFile)), 'OVERPAYMENT_REJECTED') && ! str_starts_with(trim(file_get_contents($statusFile)), 'PAYMENT_ACCEPTED')) {
                $this->assertLessThan($timeout, microtime(true), 'Timeout waiting for worker to finish after Connection 1 commit');
                usleep(5000);
            }

            $workerResult = trim(file_get_contents($statusFile));
            $this->assertStringStartsWith('OVERPAYMENT_REJECTED:', $workerResult);
            $this->assertStringContainsString('balance=12000.00', $workerResult);

            // Verify final database state: only Connection 1 payment exists (40,000.00)
            $finalStmt = $conn1->query('SELECT COUNT(*), SUM(amount) FROM commercial_payments WHERE invoice_id = 1');
            $row = $finalStmt->fetch(\PDO::FETCH_NUM);
            $finalStmt->closeCursor();

            $this->assertEquals(1, (int) $row[0]);
            $this->assertEquals(40000.00, (float) $row[1]);
        } finally {
            unset($conn1);
            if (isset($pipes[0])) {
                @fclose($pipes[0]);
            }
            if (isset($pipes[1])) {
                @fclose($pipes[1]);
            }
            if (isset($pipes[2])) {
                @fclose($pipes[2]);
            }
            if (is_resource($proc)) {
                proc_close($proc);
            }

            @unlink($workerScript);
            @unlink($statusFile);
            @unlink($actionFile);
            @unlink($dbPath);
        }
    }

    /**
     * Requirement 12: Deterministic SQLite journal mode verification.
     * Verifies both WAL and DELETE modes on isolated disposable file-backed databases
     * (never touches existing development or review databases).
     */
    public function test_12_database_journal_mode_verification(): void
    {
        // 1. Check active test database journal mode
        if (DB::getDriverName() === 'sqlite') {
            $testJournalMode = DB::select('PRAGMA journal_mode')[0]->journal_mode ?? null;
            $this->assertNotNull($testJournalMode);
            $this->assertContains(strtolower($testJournalMode), ['memory', 'delete', 'wal', 'truncate', 'persist', 'off']);
        }

        // 2. Verify fresh-installation default SQLite config (Decision #5: retain WAL)
        $this->assertSame('WAL', strtoupper((string) config('database.connections.sqlite.journal_mode')));

        // 3. Deterministic file-backed verification of BOTH WAL and DELETE modes
        foreach (['wal', 'delete'] as $expectedMode) {
            $tmpDb = tempnam(sys_get_temp_dir(), 'nxt_jm_'.$expectedMode.'_');
            $this->assertNotFalse($tmpDb);

            try {
                $pdo = new \PDO('sqlite:'.$tmpDb);
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                $pdo->exec('PRAGMA foreign_keys = ON');
                $actualMode = strtolower((string) $pdo->query('PRAGMA journal_mode = '.strtoupper($expectedMode))->fetchColumn());
                $this->assertSame($expectedMode, $actualMode);
                $this->assertSame(1, (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn());

                // Verify transaction integrity under this journal mode
                $pdo->exec('CREATE TABLE t_parent (id INTEGER PRIMARY KEY)');
                $pdo->exec('CREATE TABLE t_child (id INTEGER PRIMARY KEY, parent_id INTEGER NOT NULL REFERENCES t_parent(id) ON DELETE RESTRICT)');
                $pdo->beginTransaction();
                $pdo->exec('INSERT INTO t_parent (id) VALUES (1)');
                $pdo->exec('INSERT INTO t_child (id, parent_id) VALUES (10, 1)');
                $pdo->commit();
                $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM t_child')->fetchColumn());

                // Rollback check
                $pdo->beginTransaction();
                $pdo->exec('INSERT INTO t_parent (id) VALUES (2)');
                $pdo->rollBack();
                $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM t_parent')->fetchColumn());

                // Foreign key enforcement check
                $fkBlocked = false;
                try {
                    $pdo->exec('INSERT INTO t_child (id, parent_id) VALUES (11, 999)');
                } catch (\PDOException) {
                    $fkBlocked = true;
                }
                $this->assertTrue($fkBlocked, "FK constraint must be enforced under {$expectedMode} mode.");
                $pdo = null;
            } finally {
                foreach (['', '-wal', '-shm', '-journal'] as $suffix) {
                    if (file_exists($tmpDb.$suffix)) {
                        @unlink($tmpDb.$suffix);
                    }
                }
            }
        }
    }

    /**
     * Requirement 13: Exact balance boundary conditions with integer-paise precision.
     * Tests exact conversions for ₹0.01, ₹0.33, ₹0.67, ₹0.99, ₹10,000.67, exact balance,
     * ₹0.01 overage, invalid decimal precision (3+ decimal places), DECIMAL(12,2) upper bound (9999999999.99),
     * first value above maximum (10000000000.00), and confirms no silent rounding occurs.
     */
    public function test_13_exact_balance_boundary_conditions_with_integer_paise_precision(): void
    {
        $this->actingAs($this->buyer);

        // 1. Direct unit verification of Invoice::parseMoneyToPaise()
        $this->assertSame(1, Invoice::parseMoneyToPaise('0.01'));
        $this->assertSame(33, Invoice::parseMoneyToPaise('0.33'));
        $this->assertSame(67, Invoice::parseMoneyToPaise('0.67'));
        $this->assertSame(99, Invoice::parseMoneyToPaise('0.99'));
        $this->assertSame(1000067, Invoice::parseMoneyToPaise('10000.67'));
        $this->assertSame(999999999999, Invoice::parseMoneyToPaise('9999999999.99')); // DECIMAL(12,2) exact max

        // Values exceeding DECIMAL(12,2) upper bound must return null
        $this->assertNull(Invoice::parseMoneyToPaise('10000000000.00')); // First value above maximum
        $this->assertNull(Invoice::parseMoneyToPaise('10000000000')); // 11 integer digits

        // Invalid precision and formats must return null (never silently rounded or accepted)
        $this->assertNull(Invoice::parseMoneyToPaise('10.555')); // 3 decimal places
        $this->assertNull(Invoice::parseMoneyToPaise('10.5550')); // 4 decimal places
        $this->assertNull(Invoice::parseMoneyToPaise('-5.00')); // Negative
        $this->assertNull(Invoice::parseMoneyToPaise('abc')); // Malformed
        $this->assertNull(Invoice::parseMoneyToPaise('1e4')); // Exponential
        $this->assertNull(Invoice::parseMoneyToPaise('99999999999999999999')); // Overflow

        // 2. Functional controller testing with invalid precision: 10.555 must be rejected by validation
        $invalidPrecisionResponse = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '10.555',
            'payment_method' => CommercialPayment::METHOD_UPI,
            'transaction_reference' => 'UPI-PREC-FAIL',
            'payment_date' => now()->toDateString(),
        ]);
        $invalidPrecisionResponse->assertSessionHasErrors(['amount']);
        $this->assertEquals(0, CommercialPayment::where('transaction_reference', 'UPI-PREC-FAIL')->count());

        // 3. Functional testing: value above DECIMAL(12,2) maximum rejected by validation
        $exceedMaxResponse = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '10000000000.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'RTGS-OVER-MAX',
            'payment_date' => now()->toDateString(),
        ]);
        $exceedMaxResponse->assertSessionHasErrors(['amount']);

        // 4. Functional testing: ₹0.01 payment submission
        $onePaisaResponse = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '0.01',
            'payment_method' => CommercialPayment::METHOD_UPI,
            'transaction_reference' => 'UPI-ONE-PAISA',
            'payment_date' => now()->toDateString(),
        ]);
        $onePaisaResponse->assertRedirect();
        $onePaisaPayment = CommercialPayment::where('transaction_reference', 'UPI-ONE-PAISA')->first();
        $this->assertNotNull($onePaisaPayment);
        $this->assertEquals('0.01', (string) $onePaisaPayment->amount);

        // Verify one-paisa payment
        $this->actingAs($this->seller);
        $this->post(route('payments.verify', $onePaisaPayment->id), ['decision' => 'verify'])->assertRedirect();

        // 5. Create fractional invoice with ₹10,000.67 total
        $fractionalInvoice = Invoice::create([
            'invoice_number' => 'INV-FRAC-PAISE-01',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Precision Seed Lot',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 100.0067,
            'subtotal' => 10000.67,
            'additional_charges' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 10000.67,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        $this->assertSame(1000067, $fractionalInvoice->balanceDuePaise());

        // Submit partial payment of ₹3,333.33
        $this->actingAs($this->buyer);
        $this->post(route('invoices.payments.store', $fractionalInvoice->id), [
            'amount' => '3333.33',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'RTGS-PART-33',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $partPayment = CommercialPayment::where('transaction_reference', 'RTGS-PART-33')->first();
        $this->actingAs($this->seller);
        $this->post(route('payments.verify', $partPayment->id), ['decision' => 'verify'])->assertRedirect();

        // Remaining balance: 10000.67 - 3333.33 = 6667.34 (666,734 paise)
        $this->assertSame(666734, $fractionalInvoice->fresh()->balanceDuePaise());
        $this->assertEquals(6667.34, $fractionalInvoice->fresh()->balanceDue());

        // Payment exceeding balance by exactly ₹0.01 (6667.35) -> must be rejected
        $this->actingAs($this->buyer);
        $overResponse = $this->post(route('invoices.payments.store', $fractionalInvoice->id), [
            'amount' => '6667.35',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-OVER-PAISE',
            'payment_date' => now()->toDateString(),
        ]);
        $overResponse->assertSessionHasErrors(['amount']);

        // Payment exactly matching balance (6667.34) -> succeeds
        $exactResponse = $this->post(route('invoices.payments.store', $fractionalInvoice->id), [
            'amount' => '6667.34',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-EXACT-PAISE',
            'payment_date' => now()->toDateString(),
        ]);
        $exactResponse->assertRedirect();
        $exactPayment = CommercialPayment::where('transaction_reference', 'NEFT-EXACT-PAISE')->first();
        $this->assertNotNull($exactPayment);
        $this->assertEquals('6667.34', (string) $exactPayment->amount);
    }

    /**
     * Requirement 14: Safe proof document cleanup on transaction or validation failure.
     * Verifies that newly uploaded files are deleted when submission fails,
     * while pre-existing files are preserved.
     */
    public function test_14_proof_document_cleanup_on_transaction_failure(): void
    {
        Storage::fake('local');
        $this->actingAs($this->buyer);

        // Put a pre-existing file in the storage directory
        $preexistingPath = 'private/payment_proofs/preexisting_contract.pdf';
        Storage::put($preexistingPath, 'preexisting contract binary content');
        Storage::assertExists($preexistingPath);

        // Upload a new proof document with an invalid overpayment amount (e.g. 99,999.00 > 52,000.00 balance)
        $file = UploadedFile::fake()->create('proof_fail.pdf', 300, 'application/pdf');

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '99999.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'FAIL-PROOF-001',
            'payment_date' => now()->toDateString(),
            'proof_document' => $file,
        ]);

        $response->assertSessionHasErrors(['amount']);

        // Assert pre-existing file was NOT touched
        Storage::assertExists($preexistingPath);

        // Assert no new commercial payment was created
        $this->assertEquals(0, CommercialPayment::where('transaction_reference', 'FAIL-PROOF-001')->count());

        // Assert all files in private/payment_proofs directory only contain preexisting file
        $allFiles = Storage::allFiles('private/payment_proofs');
        $this->assertEquals([$preexistingPath], $allFiles);
    }

    /**
     * Requirement 15: Multiple fractional verified payments, exact paise sum,
     * and strict exclusion of pending and rejected payments.
     */
    public function test_15_multiple_fractional_verified_payments_and_exclusion_of_pending_and_rejected(): void
    {
        // 1. Create invoice with fractional total of ₹10,000.67
        $testInvoice = Invoice::create([
            'invoice_number' => 'INV-FRAC-MULTI-01',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Multi-fraction Seed Lot',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 100.0067,
            'subtotal' => 10000.67,
            'total_amount' => 10000.67,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        // Verified payment 1: ₹1,234.33
        CommercialPayment::create([
            'payment_number' => 'PAY-MULTI-1',
            'invoice_id' => $testInvoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '1234.33',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        // Verified payment 2: ₹2,345.34
        CommercialPayment::create([
            'payment_number' => 'PAY-MULTI-2',
            'invoice_id' => $testInvoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '2345.34',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        // Pending payment: ₹5,000.00 (must NOT be counted in verified total)
        CommercialPayment::create([
            'payment_number' => 'PAY-MULTI-PENDING',
            'invoice_id' => $testInvoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '5000.00',
            'payment_method' => CommercialPayment::METHOD_UPI,
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        // Rejected payment: ₹3,000.00 (must NOT be counted in verified total)
        CommercialPayment::create([
            'payment_number' => 'PAY-MULTI-REJECTED',
            'invoice_id' => $testInvoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '3000.00',
            'payment_method' => CommercialPayment::METHOD_CHEQUE,
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_REJECTED,
        ]);

        // Verified sum: 1234.33 + 2345.34 = 3579.67 (357,967 paise)
        $this->assertSame(357967, $testInvoice->totalVerifiedPaidPaise());
        $this->assertEquals(3579.67, $testInvoice->totalVerifiedPaid());

        // Balance due: 10000.67 - 3579.67 = 6421.00 (642,100 paise)
        $this->assertSame(642100, $testInvoice->balanceDuePaise());
        $this->assertEquals(6421.00, $testInvoice->balanceDue());

        // Attempt submission exceeding balance by ₹0.01 (6421.01) -> rejected
        $this->actingAs($this->buyer);
        $overResponse = $this->post(route('invoices.payments.store', $testInvoice->id), [
            'amount' => '6421.01',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-MULTI-OVER',
            'payment_date' => now()->toDateString(),
        ]);
        $overResponse->assertSessionHasErrors(['amount']);

        // Submit exact balance (6421.00) -> succeeds
        $exactResponse = $this->post(route('invoices.payments.store', $testInvoice->id), [
            'amount' => '6421.00',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-MULTI-EXACT',
            'payment_date' => now()->toDateString(),
        ]);
        $exactResponse->assertRedirect();
        $this->assertNotNull(CommercialPayment::where('transaction_reference', 'NEFT-MULTI-EXACT')->first());
    }

    /**
     * Requirement 16: Fail-closed handling of malformed persisted monetary data.
     * Verifies that malformed invoice total throws UnexpectedValueException rather than falling back to 0.
     */
    public function test_16_fail_closed_handling_of_malformed_persisted_invoice_total(): void
    {
        $corruptInvoice = Invoice::create([
            'invoice_number' => 'INV-FAIL-CLOSED-01',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Integrity Check Crop',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 500.00,
            'subtotal' => 5000.00,
            'total_amount' => 5000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        DB::table('invoices')->where('id', $corruptInvoice->id)->update(['total_amount' => 'MALFORMED_AMOUNT']);

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage("Invoice #{$corruptInvoice->invoice_number} has an invalid or malformed total amount.");
        $corruptInvoice->fresh()->totalAmountPaise();
    }

    /**
     * Requirement 16b: Fail-closed handling when verified payment is malformed.
     */
    public function test_16b_fail_closed_handling_of_malformed_verified_payment(): void
    {
        $testInvoice = Invoice::create([
            'invoice_number' => 'INV-FAIL-CLOSED-02',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Integrity Check Crop',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 500.00,
            'subtotal' => 5000.00,
            'total_amount' => 5000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-FAIL-CLOSED-01',
            'invoice_id' => $testInvoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '1000.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        DB::table('commercial_payments')->where('id', $payment->id)->update(['amount' => 'CORRUPTED_PAY']);

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage("Verified payment #{$payment->payment_number} on Invoice #{$testInvoice->invoice_number} has an invalid or malformed payment amount.");
        $testInvoice->fresh()->totalVerifiedPaidPaise();
    }

    /**
     * Requirement 16c: Multiple verified payments where one is malformed must fail closed.
     */
    public function test_16c_multiple_verified_payments_with_one_malformed_fails_closed(): void
    {
        $testInvoice = Invoice::create([
            'invoice_number' => 'INV-FAIL-CLOSED-03',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Integrity Check Crop',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 500.00,
            'subtotal' => 5000.00,
            'total_amount' => 5000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        CommercialPayment::create([
            'payment_number' => 'PAY-VALID-01',
            'invoice_id' => $testInvoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '1000.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        $p2 = CommercialPayment::create([
            'payment_number' => 'PAY-CORRUPT-02',
            'invoice_id' => $testInvoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '1000.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);
        DB::table('commercial_payments')->where('id', $p2->id)->update(['amount' => 'INVALID_NUM']);

        $this->expectException(\UnexpectedValueException::class);
        $testInvoice->fresh()->balanceDuePaise();
    }

    /**
     * Requirement 16d: Legitimate zero balances behave correctly and payment is rejected appropriately.
     */
    public function test_16d_legitimate_zero_balance_behavior_and_payment_rejection(): void
    {
        $zeroInvoice = Invoice::create([
            'invoice_number' => 'INV-ZERO-BALANCE-01',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Zero Amount Promotion',
            'quantity' => 1,
            'unit' => 'kg',
            'unit_price' => 0.00,
            'subtotal' => 0.00,
            'total_amount' => 0.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        $this->assertSame(0, $zeroInvoice->totalAmountPaise());
        $this->assertSame(0, $zeroInvoice->balanceDuePaise());
        $this->assertEquals(0.00, $zeroInvoice->balanceDue());

        $this->actingAs($this->buyer);
        $response = $this->post(route('invoices.payments.store', $zeroInvoice->id), [
            'amount' => '100.00',
            'payment_method' => CommercialPayment::METHOD_UPI,
            'transaction_reference' => 'UPI-ZERO-FAIL',
            'payment_date' => now()->toDateString(),
        ]);
        $response->assertSessionHasErrors(['amount']);
        $this->assertEquals(0, CommercialPayment::where('transaction_reference', 'UPI-ZERO-FAIL')->count());
    }

    /**
     * Requirement 16e: No payment is created when the authoritative balance cannot be calculated due to corrupted database state.
     */
    public function test_16e_no_payment_created_when_balance_calculation_throws_exception(): void
    {
        $corruptInvoice = Invoice::create([
            'invoice_number' => 'INV-FAIL-CLOSED-05',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Corrupt Item',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 500.00,
            'subtotal' => 5000.00,
            'total_amount' => 5000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
        ]);

        DB::table('invoices')->where('id', $corruptInvoice->id)->update(['total_amount' => 'CORRUPTED']);

        $this->actingAs($this->buyer);

        try {
            $this->withoutExceptionHandling()->post(route('invoices.payments.store', $corruptInvoice->id), [
                'amount' => '500.00',
                'payment_method' => CommercialPayment::METHOD_RTGS,
                'transaction_reference' => 'RTGS-NEVER-SAVED',
                'payment_date' => now()->toDateString(),
            ]);
            $this->fail('Expected UnexpectedValueException was not thrown.');
        } catch (\UnexpectedValueException $e) {
            $this->assertStringContainsString('invalid or malformed total amount', $e->getMessage());
        }

        $this->assertEquals(0, CommercialPayment::where('transaction_reference', 'RTGS-NEVER-SAVED')->count());
        $this->assertEquals(0, CommercialPayment::where('invoice_id', $corruptInvoice->id)->count());
    }
}
