<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLedgerEntry extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const MICRO_UNIT_SCALE = 10000;

    public const ACCOUNT_PHYSICAL_DOCK = 'physical_receiving_dock';

    public const ACCOUNT_PHYSICAL_STORAGE = 'physical_storage_compartment';

    public const ACCOUNT_PHYSICAL_QUARANTINE = 'physical_quarantine_zone';

    public const ACCOUNT_PHYSICAL_REJECTED = 'physical_rejected_bay';

    public const ACCOUNT_LOGICAL_TRANSIT_INBOUND = 'logical_transit_inbound';

    public const ACCOUNT_LOGICAL_TRANSIT_OUTBOUND = 'logical_transit_outbound';

    public const ACCOUNT_LOGICAL_SHRINKAGE = 'logical_shrinkage_loss';

    public const ACCOUNT_LOGICAL_CONVERSION = 'logical_conversion_clearing';

    public const ENTRY_DEBIT = 'debit';

    public const ENTRY_CREDIT = 'credit';

    protected $fillable = [
        'transaction_number',
        'idempotency_key',
        'account_type',
        'warehouse_id',
        'compartment_id',
        'produce_lot_id',
        'commodity_name',
        'assigned_grade',
        'canonical_unit',
        'custody_owner_type',
        'custody_owner_id',
        'entry_type',
        'quantity_micro_units',
        'reference_type',
        'reference_id',
        'reversal_of_entry_id',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_micro_units' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public static function toMicroUnits(float $quantity): int
    {
        return (int) round($quantity * self::MICRO_UNIT_SCALE);
    }

    public static function fromMicroUnits(int $microUnits): float
    {
        return round($microUnits / self::MICRO_UNIT_SCALE, 4);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function compartment(): BelongsTo
    {
        return $this->belongsTo(WarehouseCompartment::class, 'compartment_id');
    }

    public function produceLot(): BelongsTo
    {
        return $this->belongsTo(ProduceLot::class, 'produce_lot_id');
    }
}
