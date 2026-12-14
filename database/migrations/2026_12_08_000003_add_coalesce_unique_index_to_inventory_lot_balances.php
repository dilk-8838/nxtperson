<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $duplicates = DB::select(<<<'SQL'
            SELECT COUNT(*) AS cnt
            FROM inventory_lot_balances
            GROUP BY
                warehouse_id,
                compartment_id,
                COALESCE(produce_lot_id, 0),
                commodity_name,
                canonical_unit,
                custody_owner_type,
                COALESCE(custody_owner_id, 0)
            HAVING COUNT(*) > 1
        SQL);
        if ($duplicates !== []) {
            throw new \RuntimeException('Precondition failed: duplicate inventory_lot_balances dimension rows detected (' . count($duplicates) . ' group(s)). Reconcile duplicates before creating uq_lot_balance_dim_coalesce.');
        }

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX IF NOT EXISTS uq_lot_balance_dim_coalesce
            ON inventory_lot_balances (
                warehouse_id,
                compartment_id,
                COALESCE(produce_lot_id, 0),
                commodity_name,
                canonical_unit,
                custody_owner_type,
                COALESCE(custody_owner_id, 0)
            )
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $duplicates = DB::select(<<<'SQL'
            SELECT COUNT(*) AS cnt
            FROM inventory_lot_balances
            GROUP BY
                warehouse_id,
                compartment_id,
                COALESCE(produce_lot_id, 0),
                commodity_name,
                canonical_unit,
                custody_owner_type,
                COALESCE(custody_owner_id, 0)
            HAVING COUNT(*) > 1
        SQL);
        if ($duplicates !== []) {
            throw new \RuntimeException('Precondition failed: duplicate inventory_lot_balances dimension rows detected (' . count($duplicates) . ' group(s)). Reconcile duplicates before creating uq_lot_balance_dim_coalesce.');
        }

        DB::statement('DROP INDEX IF EXISTS uq_lot_balance_dim_coalesce');
    }
};
