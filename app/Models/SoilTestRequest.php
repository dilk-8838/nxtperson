<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoilTestRequest extends Model
{
    use HasFactory;

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_SAMPLE_COLLECTION = 'sample_collection';

    public const STATUS_TESTING_IN_PROGRESS = 'testing_in_progress';

    public const STATUS_REPORT_AVAILABLE = 'report_available';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'request_number',
        'farmer_id',
        'assigned_officer_id',
        'organization_type',
        'organization_id',
        'farmer_name',
        'phone',
        'email',
        'farm_name',
        'district',
        'taluka',
        'village',
        'area_acres',
        'current_crop',
        'testing_package',
        'preferred_date',
        'notes',
        'attachment_path',
        'status',
        'scheduled_at',
        'sample_collected_at',
        'report_available_at',
        'report_path',
        'admin_notes',
    ];

    protected $casts = [
        'preferred_date' => 'date',
        'scheduled_at' => 'datetime',
        'sample_collected_at' => 'datetime',
        'report_available_at' => 'datetime',
        'area_acres' => 'decimal:2',
    ];

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public static function generateRequestNumber(): string
    {
        return 'STR-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED => 'Submitted',
            self::STATUS_UNDER_REVIEW => 'Under Review',
            self::STATUS_SCHEDULED => 'Scheduled',
            self::STATUS_SAMPLE_COLLECTION => 'Sample Collection',
            self::STATUS_TESTING_IN_PROGRESS => 'Testing in Progress',
            self::STATUS_REPORT_AVAILABLE => 'Report Available',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }
}
