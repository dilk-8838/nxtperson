<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UnitConversionTransaction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'conversion_number',
        'warehouse_id',
        'compartment_id',
        'source_lot_id',
        'source_quantity_micro_units',
        'source_unit',
        'destination_quantity_micro_units',
        'destination_unit',
        'conversion_ratio',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'source_quantity_micro_units' => 'integer',
            'destination_quantity_micro_units' => 'integer',
            'conversion_ratio' => 'decimal:6',
            'created_at' => 'datetime',
        ];
    }
}
