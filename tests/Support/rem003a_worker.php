<?php

declare(strict_types=1);

use App\Http\Controllers\FpoApprovalController;
use App\Http\Controllers\FpoExceptionController;
use App\Http\Controllers\FpoInventoryPostingController;
use App\Http\Controllers\RfqController;
use App\Models\FpoGateEntry;
use App\Models\FpoInventoryPosting;
use App\Models\FpoMember;
use App\Models\FpoOperationalException;
use App\Models\GoodsReceiptNote;
use App\Models\ProcurementRequirement;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\ProduceInventoryService;
use App\Services\ShipmentService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

if ($argc < 6) {
    fwrite(STDERR, "Usage: php rem003a_worker.php <dbPath> <barrierDir> <workerId> <scenario> <payloadJson>\n");
    exit(2);
}

[, $dbPath, $barrierDir, $workerId, $scenario, $payloadJson] = $argv;
$payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Config::set('database.default', 'sqlite');
Config::set('database.connections.sqlite.database', $dbPath);
Config::set('database.connections.sqlite.journal_mode', $payload['journal_mode'] ?? 'WAL');
Config::set('database.connections.sqlite.synchronous', $payload['synchronous'] ?? 'FULL');
Config::set('database.connections.sqlite.busy_timeout', $payload['busy_timeout'] ?? 5000);
Config::set('database.connections.sqlite.foreign_key_constraints', true);
DB::purge('sqlite');
DB::reconnect('sqlite');

// Signal ready and wait for coordinator barrier
file_put_contents($barrierDir.DIRECTORY_SEPARATOR."ready_{$workerId}", '1');
$goFile = $barrierDir.DIRECTORY_SEPARATOR.'go';
$deadline = microtime(true) + 15.0;
while (! is_file($goFile)) {
    if (microtime(true) > $deadline) {
        echo json_encode(['worker' => $workerId, 'ok' => false, 'error' => 'Barrier timeout']);
        exit(1);
    }
    usleep(5000);
}

$start = microtime(true);
try {
    $result = match ($scenario) {
        'reserve' => \App\Support\SqliteSerializedWrite::run(function () use ($payload) {
            app(ProduceInventoryService::class)->reserveStock((int) $payload['lot_id'], null, null, (float) $payload['qty']);
            $lot = ProduceLot::findOrFail($payload['lot_id']);
            $res = \App\Models\ProduceReservation::create([
                'reservation_number' => 'RES-MP-'.\Illuminate\Support\Str::random(6),
                'produce_lot_id' => $lot->id,
                'buyer_id' => (int) $payload['user_id'],
                'quantity_kg' => (float) $payload['qty'],
                'price_per_kg' => (float) ($lot->buyer_sale_price_per_kg ?? 60),
                'total_price' => (float) $payload['qty'] * (float) ($lot->buyer_sale_price_per_kg ?? 60),
                'status' => 'confirmed',
            ]);

            return ['reservation_id' => $res->id];
        }),
        'shipment' => (function () use ($payload) {
            $po = PurchaseOrder::findOrFail($payload['po_id']);
            $seller = User::findOrFail($payload['user_id']);
            $s = app(ShipmentService::class)->createAndDispatch($po, $seller, $payload['data'], $payload['items']);

            return ['shipment_id' => $s->id];
        })(),
        'rfq' => (function () use ($payload) {
            $buyer = User::findOrFail($payload['user_id']);
            Auth::login($buyer);
            $req = Request::create('/buyer/rfqs', 'POST', [
                'procurement_requirement_id' => $payload['req_id'],
                'title' => 'Concurrent RFQ '.$payload['worker_tag'],
                'item_type' => 'produce',
                'quantity' => 100,
                'unit' => 'kg',
                'delivery_district' => 'Rajkot',
                'target_delivery_date' => date('Y-m-d', strtotime('+4 days')),
                'invited_sellers' => [$payload['seller_token']],
            ]);
            app(RfqController::class)->store($req);

            return ['rfq_created' => true];
        })(),
        'fpo_approve' => (function () use ($payload) {
            $approver = User::findOrFail($payload['user_id']);
            Auth::login($approver);
            $entry = FpoGateEntry::findOrFail($payload['entry_id']);
            $req = Request::create("/fpo/gate-entries/{$entry->id}/approve", 'POST', [
                'decision' => 'approved',
                'assigned_grade' => 'Good',
            ]);
            app(FpoApprovalController::class)->approve($req, $entry);

            return ['approved' => true];
        })(),
        'fpo_post' => (function () use ($payload) {
            $actor = User::findOrFail($payload['user_id']);
            Auth::login($actor);
            $entry = FpoGateEntry::findOrFail($payload['entry_id']);
            $req = Request::create("/fpo/gate-entries/{$entry->id}/inventory/post", 'POST', []);
            app(FpoInventoryPostingController::class)->post($req, $entry);

            return ['posted' => true];
        })(),
        'fpo_reverse' => (function () use ($payload) {
            $actor = User::findOrFail($payload['user_id']);
            Auth::login($actor);
            $entry = FpoGateEntry::findOrFail($payload['entry_id']);
            $posting = FpoInventoryPosting::findOrFail($payload['posting_id']);
            $req = Request::create("/fpo/gate-entries/{$entry->id}/inventory/{$posting->id}/reversal", 'POST', [
                'reversal_reason' => 'Concurrent reversal test',
            ]);
            app(FpoInventoryPostingController::class)->reversal($req, $entry, $posting);

            return ['reversed' => true];
        })(),
        'fpo_exception_resolve' => (function () use ($payload) {
            $actor = User::findOrFail($payload['user_id']);
            Auth::login($actor);
            $exc = FpoOperationalException::findOrFail($payload['exception_id']);
            $req = Request::create("/fpo/exceptions/{$exc->id}/resolve", 'POST', [
                'resolution_action' => 'Concurrent resolve by '.$actor->id,
                'resolution_reason' => 'Verified concurrent resolution',
            ]);
            app(FpoExceptionController::class)->resolve($req, $exc);

            return ['resolved_by' => $actor->id];
        })(),
        'grn_finalize' => (function () use ($payload) {
            $actor = User::findOrFail($payload['user_id']);
            $grn = GoodsReceiptNote::findOrFail($payload['grn_id']);
            $finalized = app(GrnService::class)->finalizePhysicalGrn($grn, $actor, 'Concurrent GRN finalize');

            return ['grn_status' => $finalized->status];
        })(),
        'grn_commercial_decision' => (function () use ($payload) {
            $actor = User::findOrFail($payload['user_id']);
            $grn = GoodsReceiptNote::findOrFail($payload['grn_id']);
            $decided = app(GrnService::class)->recordCommercialDecision($grn, $actor, 'accept', 'Concurrent commercial decision');

            return ['commercial_status' => $decided->commercial_status];
        })(),
        'membership_revoke' => (function () use ($payload) {
            $actor = User::findOrFail($payload['actor_id']);
            $member = FpoMember::findOrFail($payload['member_id']);
            $updated = app(OrganizationMembershipService::class)->updateFpoMembership(
                $member,
                null,
                FpoMember::STATUS_INACTIVE,
                $actor,
                'Concurrent revocation'
            );

            return ['status' => $updated->status];
        })(),
        'bench_write' => (function () use ($payload) {
            $latencies = [];
            $okCount = 0;
            $errCount = 0;
            for ($i = 0; $i < (int) $payload['iterations']; $i++) {
                $t0 = microtime(true);
                try {
                    \App\Support\SqliteSerializedWrite::run(function () use ($i, $payload): void {
                        DB::table('bench_counters')->where('id', 1)->increment('val', 1);
                        DB::table('bench_events')->insert(['worker' => $payload['worker_tag'], 'seq' => $i]);
                    });
                    $okCount++;
                } catch (Throwable) {
                    $errCount++;
                }
                $latencies[] = round((microtime(true) - $t0) * 1000, 2);
            }

            return [
                'ok_count' => $okCount,
                'err_count' => $errCount,
                'latencies_ms' => $latencies,
                'journal_mode' => strtolower((string) DB::connection('sqlite')->scalar('PRAGMA journal_mode')),
            ];
        })(),
        default => throw new RuntimeException("Unknown scenario: {$scenario}"),
    };

    echo json_encode([
        'worker' => $workerId,
        'ok' => true,
        'duration_ms' => round((microtime(true) - $start) * 1000, 2),
        'result' => $result,
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'worker' => $workerId,
        'ok' => false,
        'duration_ms' => round((microtime(true) - $start) * 1000, 2),
        'error_class' => $e::class,
        'error' => $e->getMessage(),
    ]);
}
