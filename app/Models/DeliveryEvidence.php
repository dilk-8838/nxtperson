<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DeliveryEvidence extends Model
{
    use HasFactory;

    protected $table = 'delivery_evidences';

    protected $fillable = [
        'transaction_type',
        'transaction_id',
        'uploaded_by',
        'evidence_category',
        'storage_disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'file_size',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function transaction(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return route('delivery-evidence.show', $this->id);
    }
}
