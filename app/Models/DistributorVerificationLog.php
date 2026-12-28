<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributorVerificationLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'distributor_id',
        'actor_id',
        'action',
        'previous_status',
        'new_status',
        'contract_reference',
        'contract_valid_until',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'contract_valid_until' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
