<?php

namespace App\Console\Commands;

use App\Services\InventoryLedgerService;
use Illuminate\Console\Command;

class ReconcileInventoryLedgerCommand extends Command
{
    protected $signature = 'inventory:reconcile';

    protected $description = 'Reconcile materialized inventory_lot_balances against immutable inventory_ledger_entries.';

    public function handle(InventoryLedgerService $ledgerService): int
    {
        $mismatches = $ledgerService->reconcileAllBalances();
        $commercialDiffs = $ledgerService->reconcileCommercialVsPhysical();

        $this->info("Inventory ledger reconciliation complete. Fixed mismatches: {$mismatches}. Commercial-vs-physical discrepancies: ".count($commercialDiffs).'.');

        return self::SUCCESS;
    }
}
