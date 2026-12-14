<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommodityQualitySpec extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_slug',
        'commodity_name',
        'grade_code',
        'version',
        'max_moisture_percent',
        'max_foreign_matter_percent',
        'max_damaged_percent',
        'deduction_rules',
        'is_active',
        'requires_external_approval',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'max_moisture_percent' => 'decimal:2',
            'max_foreign_matter_percent' => 'decimal:2',
            'max_damaged_percent' => 'decimal:2',
            'deduction_rules' => 'array',
            'is_active' => 'boolean',
            'requires_external_approval' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Freeze an immutable snapshot of this specification for a Purchase Order.
     *
     * @return array<string, mixed>
     */
    public function toFrozenSnapshot(): array
    {
        return [
            'id' => $this->id,
            'crop_slug' => $this->crop_slug,
            'commodity_name' => $this->commodity_name,
            'grade_code' => $this->grade_code,
            'version' => $this->version,
            'max_moisture_percent' => $this->max_moisture_percent,
            'max_foreign_matter_percent' => $this->max_foreign_matter_percent,
            'max_damaged_percent' => $this->max_damaged_percent,
            'deduction_rules' => $this->deduction_rules,
            'requires_external_approval' => $this->requires_external_approval,
        ];
    }
}
