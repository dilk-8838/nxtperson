<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationOwnerRecoveryRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const MODE_ADDITIONAL_OWNER = 'additional_owner';

    public const MODE_COMPROMISED_OWNER = 'compromised_owner';

    protected $fillable = [
        'request_number',
        'organization_type',
        'organization_id',
        'requester_user_id',
        'requester_name',
        'requester_email',
        'requester_phone',
        'reason',
        'supporting_document_path',
        'status',
        'recovery_mode',
        'reviewed_by',
        'granted_user_id',
        'compromised_user_id',
        'compromised_owner_email',
        'reviewed_at',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function grantedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_user_id');
    }

    public function compromisedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'compromised_user_id');
    }

    public function auditLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrganizationOwnerRecoveryAuditLog::class, 'recovery_request_id');
    }
}
