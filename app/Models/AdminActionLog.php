<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permanent record of administrator changes and of approvals the main admin made alone. The database refuses edits.
 */
class AdminActionLog extends Model
{
    public const UPDATED_AT = null;

    /** Prefix of every action where the main admin stood in for a missing second admin. */
    public const ALONE = 'approved_alone.';

    protected $fillable = ['actor_user_id', 'action', 'subject_type', 'subject_id', 'details'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public static function record(User $actor, string $action, ?Model $subject, string $details): self
    {
        return self::create([
            'actor_user_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'details' => $details,
        ]);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
