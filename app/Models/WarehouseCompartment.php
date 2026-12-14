<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class WarehouseCompartment extends Model
{
    use HasFactory;

    public const TYPE_CHAMBER = 'chamber';

    public const TYPE_ZONE = 'zone';

    public const TYPE_RACK = 'rack';

    public const TYPE_BIN = 'bin';

    public const HIERARCHY_LEVELS = [
        self::TYPE_CHAMBER => 1,
        self::TYPE_ZONE => 2,
        self::TYPE_RACK => 3,
        self::TYPE_BIN => 4,
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_DEACTIVATED = 'deactivated';

    protected $attributes = [
        'is_quarantine_zone' => false,
        'status' => self::STATUS_ACTIVE,
    ];

    protected $fillable = [
        'warehouse_id',
        'parent_id',
        'code',
        'name',
        'type',
        'is_quarantine_zone',
        'capacity_kg',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_quarantine_zone' => 'boolean',
            'capacity_kg' => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WarehouseCompartment $compartment): void {
            if (! array_key_exists($compartment->type, self::HIERARCHY_LEVELS)) {
                throw new InvalidArgumentException("Invalid compartment type: {$compartment->type}");
            }

            if ($compartment->parent_id === null) {
                return;
            }

            if ($compartment->exists && (int) $compartment->parent_id === (int) $compartment->id) {
                throw new InvalidArgumentException('A compartment cannot be its own parent.');
            }

            $parent = self::findOrFail($compartment->parent_id);

            if ((int) $parent->warehouse_id !== (int) $compartment->warehouse_id) {
                throw new InvalidArgumentException('Parent compartment must belong to the same warehouse.');
            }

            $parentLevel = self::HIERARCHY_LEVELS[$parent->type] ?? 0;
            $childLevel = self::HIERARCHY_LEVELS[$compartment->type] ?? 0;

            if ($childLevel <= $parentLevel) {
                throw new InvalidArgumentException("Invalid hierarchy: {$compartment->type} cannot be nested under {$parent->type}.");
            }

            if ($compartment->exists) {
                $ancestor = $parent;
                $visited = [(int) $compartment->id];
                while ($ancestor !== null) {
                    if (in_array((int) $ancestor->id, $visited, true)) {
                        throw new InvalidArgumentException('Circular compartment hierarchy detected.');
                    }
                    $visited[] = (int) $ancestor->id;
                    $ancestor = $ancestor->parent_id ? self::find($ancestor->parent_id) : null;
                }
            }
        });
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(WarehouseCompartment::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(WarehouseCompartment::class, 'parent_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
