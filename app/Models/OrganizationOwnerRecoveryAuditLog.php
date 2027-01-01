<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationOwnerRecoveryAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'recovery_request_id',
        'organization_type',
        'organization_id',
        'action',
        'recovery_mode',
        'previous_status',
        'new_status',
        'actor_user_id',
        'granted_user_id',
        'compromised_user_id',
        'compromised_owner_email',
        'active_owner_count_before',
        'active_owner_count_after',
        'resolution_notes',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function recoveryRequest(): BelongsTo
    {
        return $this->belongsTo(OrganizationOwnerRecoveryRequest::class, 'recovery_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function grantedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_user_id');
    }

    public function compromisedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'compromised_user_id');
    }
}
