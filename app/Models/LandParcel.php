<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandParcel extends Model
{
    use HasFactory;

    protected $fillable = [
        'parcel_code',
        'farmer_id',
        'farm_name',
        'district',
        'taluka',
        'village',
        'area_acres',
        'crop_name',
        'crop_stage',
        'soil_type',
        'irrigation_type',
        'center_latitude',
        'center_longitude',
        'boundary_geojson',
        'satellite_provider',
        'imagery_date',
        'cloud_coverage_percentage',
        'ndvi_mean',
        'ndwi_mean',
        'health_status',
    ];

    protected $casts = [
        'area_acres' => 'decimal:2',
        'center_latitude' => 'decimal:7',
        'center_longitude' => 'decimal:7',
        'boundary_geojson' => 'array',
        'imagery_date' => 'date',
        'cloud_coverage_percentage' => 'decimal:2',
        'ndvi_mean' => 'decimal:3',
        'ndwi_mean' => 'decimal:3',
    ];

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }
}
