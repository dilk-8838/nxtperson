<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLotBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'compartment_id',
        'produce_lot_id',
        'commodity_name',
        'assigned_grade',
        'canonical_unit',
        'custody_owner_type',
        'custody_owner_id',
        'balance_micro_units',
        'is_quarantined',
    ];

    protected function casts(): array
    {
        return [
            'balance_micro_units' => 'integer',
            'is_quarantined' => 'boolean',
        ];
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

    public function balanceDecimal(): float
    {
        return InventoryLedgerEntry::fromMicroUnits((int) $this->balance_micro_units);
    }
}
